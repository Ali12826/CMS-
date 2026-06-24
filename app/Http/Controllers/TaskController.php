<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\Admin;
use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Str;

class TaskController extends Controller
{
    /**
     * Constructor: Ensures that only logged-in users can access these methods.
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Helper to check exact access levels.
     */
    private function getUserRoles()
    {
        $user = Auth::user();
        $isAdmin = $user->user_role == 1; // 1 = Admin, 2 = Employee
        $isITAdmin = $isAdmin && $user->department && strtolower($user->department->dept_name) === 'it';
        $isNonITAdmin = $isAdmin && (!$user->department || strtolower($user->department->dept_name) !== 'it');
        $isEmployee = $user->user_role == 2;

        return compact('user', 'isAdmin', 'isITAdmin', 'isNonITAdmin', 'isEmployee');
    }

    /**
     * Security Guard: Prevents users from viewing/editing tasks they don't own.
     */
    private function authorizeTaskAccess(Task $task)
    {
        $roles = $this->getUserRoles();
        extract($roles);

        if ($isITAdmin) {
            return true; // IT Admin has global access
        }

        // Allow access if they are assigned the task OR if they created the task
        if ($isEmployee && $task->t_user_id !== $user->user_id && $task->assigned_by !== $user->user_id) {
            abort(403, 'Unauthorized action. You can only access your own tasks.');
        }

        // Allow access if task is in their department OR if they created the task
        if ($isNonITAdmin && $task->dept_id !== $user->dept_id && $task->assigned_by !== $user->user_id) {
            abort(403, 'Unauthorized action. You can only access tasks within your department.');
        }
    }

    /**
     * Display the main Dashboard/Task List.
     */
    public function index(Request $request)
    {
        $roles = $this->getUserRoles();
        extract($roles);

        // Default to 'to_me' (Tasks assigned to the logged-in user)
        $assignFilter = $request->input('assign_filter', 'to_me');

        // If Admin visits without a filter, show 'all' by default
        if ($isAdmin && !$request->has('assign_filter')) {
            $assignFilter = 'all';
        }

        // Start building the query with Eager Loading
        $query = Task::with(['department', 'assignedTo', 'assignedBy'])
                     ->orderBy('task_id', 'desc');

        // ================================================================
        // STRICT VISIBILITY RULES (Fixes the "Assigned By Me" bug)
        // ================================================================
        $query->where(function($q) use ($user, $isEmployee, $isNonITAdmin) {
            if ($isEmployee) {
                // Employees see tasks assigned TO them OR created BY them
                $q->where('t_user_id', $user->user_id)
                  ->orWhere('assigned_by', $user->user_id);
            } elseif ($isNonITAdmin) {
                // Non-IT Admins see tasks in their dept OR created BY them
                $q->where('dept_id', $user->dept_id)
                  ->orWhere('assigned_by', $user->user_id);
            }
        });
        // IT Admins bypass this block and see everything.

        // ================================================================
        // USER SELECTED FILTERS
        // ================================================================

        // Apply "View Mode" Filter
        if ($assignFilter == 'to_me') {
            $query->where('t_user_id', $user->user_id);
        } elseif ($assignFilter == 'by_me') {
            $query->where('assigned_by', $user->user_id);
        }

        // Apply Search Filter (Title)
        if ($request->filled('q')) {
            $query->where('t_title', 'LIKE', '%' . $request->q . '%');
        }

        // Apply Department Filter
        $deptFilter = $request->input('dept_id', 'all');
        if ($deptFilter != 'all') {
            $query->where('dept_id', $deptFilter);
        }

        // Apply Employee Filter
        if ($request->filled('employee_id') && $request->employee_id != 'all') {
            $query->where('t_user_id', $request->employee_id);
        }

        // Apply Status Filter
        if ($request->filled('status') && $request->status != 'all') {
            $query->where('status', $request->status);
        }

        // ----------------------------------------------------------------
        // STATISTICS (TOP PANELS)
        // ----------------------------------------------------------------
        $totalTasks = (clone $query)->count();
        $completed  = (clone $query)->where('status', 2)->count();
        $inProgress = (clone $query)->where('status', 1)->count();
        $incomplete = (clone $query)->where('status', 0)->count();

        // ----------------------------------------------------------------
        // PAGINATION
        // ----------------------------------------------------------------
        $tasks = $query->paginate(20)->onEachSide(1)->withQueryString();

        // ----------------------------------------------------------------
        // SIDEBAR DATA (Department Status)
        // ----------------------------------------------------------------
        $deptEmployees = DB::table('tbl_admin')
            ->join('departments', 'tbl_admin.dept_id', '=', 'departments.dept_id')
            ->whereIn('tbl_admin.user_role', [1, 2])
            ->where('tbl_admin.dept_id', $user->dept_id)
            ->select('tbl_admin.user_id', 'tbl_admin.fullname', 'tbl_admin.user_role', 'departments.dept_name')
            ->orderBy('tbl_admin.user_role', 'asc')
            ->orderBy('fullname')
            ->get();

        foreach($deptEmployees as $emp) {
            $activeTask = DB::table('task_info')
                ->where('t_user_id', $emp->user_id)
                ->whereIn('status', [0, 1])
                ->first();

            $emp->is_busy = $activeTask ? true : false;
            $emp->current_task = $activeTask ? $activeTask->t_title : '';
        }

        // ----------------------------------------------------------------
        // DROPDOWN DATA (For Filters - Now available for all roles)
        // ----------------------------------------------------------------
        $departments = Department::orderBy('dept_name', 'asc')->get();
        $employees = Admin::whereIn('user_role', [1, 2])->orderBy('fullname')->get();

        return view('tasks.index', compact(
            'tasks', 'departments', 'employees', 'assignFilter', 'totalTasks',
            'completed', 'inProgress', 'incomplete', 'deptEmployees',
            'isAdmin', 'isITAdmin', 'isNonITAdmin', 'isEmployee'
        ));
    }

    /**
     * Show the form to create a new task.
     */
    public function create()
    {
        $roles = $this->getUserRoles();
        extract($roles);

        // Fetch all departments/employees so users can assign cross-department complaints.
        // The Blade JS will handle filtering employees by selected department.
        $departments = Department::orderBy('dept_name')->get();
        $employees = Admin::whereIn('user_role', [1, 2])->orderBy('fullname')->get();

        $taskTypes = DB::table('task_types')->orderBy('task_name', 'asc')->get();

        return view('tasks.create', compact('departments', 'employees', 'taskTypes'));
    }

    public function store(Request $request)
    {
        $request->validate([
            't_title'       => 'required|string|max:255',
            'dept_id'       => 'required|integer',
            'location'      => 'nullable|string|max:255',
            't_description' => 'nullable|string',
            't_start_time'  => 'required|date',
            't_end_time'    => 'required|date|after_or_equal:t_start_time',
            't_user_id'     => 'required|integer'
        ]);

        Task::create([
            't_title'       => $request->t_title,
            'dept_id'       => $request->dept_id,
            'location'      => $request->location,
            't_description' => $request->t_description,
            't_start_time'  => Carbon::parse($request->t_start_time),
            't_end_time'    => Carbon::parse($request->t_end_time),
            't_user_id'     => $request->t_user_id,
            'assigned_by'   => Auth::id(),
            'status'        => 0
        ]);

        return redirect()->route('tasks.index')->with('success', 'Task assigned successfully!');
    }

    /**
     * Display a specific task.
     */
    public function show(int $id)
    {
        $task = Task::with(['assignedTo', 'assignedBy', 'department'])->findOrFail($id);
        $this->authorizeTaskAccess($task);

        return view('tasks.show', compact('task'));
    }

    /**
     * Show the edit form.
     */
    public function edit(int $id)
    {
        $task = Task::findOrFail($id);
        $this->authorizeTaskAccess($task);

        $roles = $this->getUserRoles();
        extract($roles);

        $departments = Department::orderBy('dept_name')->get();
        $employees = Admin::whereIn('user_role', [1, 2])->orderBy('fullname')->get();
        $taskTypes = DB::table('task_types')->orderBy('task_name', 'asc')->get();

        return view('tasks.edit', compact('task', 'departments', 'employees', 'taskTypes'));
    }

    /**
     * Update a task.
     */
    public function update(Request $request, int $id)
    {
        $task = Task::findOrFail($id);
        $this->authorizeTaskAccess($task);

        $request->validate([
            't_title'       => 'required|string|max:255',
            'dept_id'       => 'required|integer',
            'location'      => 'nullable|string|max:255',
            't_description' => 'nullable|string',
            't_start_time'  => 'required|date',
            't_end_time'    => 'required|date|after_or_equal:t_start_time',
            't_user_id'     => 'required|integer'
        ]);

        $task->update([
            't_title'       => $request->t_title,
            'dept_id'       => $request->dept_id,
            'location'      => $request->location,
            't_description' => $request->t_description,
            't_start_time'  => Carbon::parse($request->t_start_time),
            't_end_time'    => Carbon::parse($request->t_end_time),
            't_user_id'     => $request->t_user_id,
            'status'        => $request->has('status') ? $request->status : $task->status,
        ]);

        return redirect()->route('tasks.index')->with('success', 'Task updated successfully!');
    }

    /**
     * Delete a task.
     */
    public function destroy(int $id)
    {
        $task = Task::findOrFail($id);
        $this->authorizeTaskAccess($task);

        $task->delete();

        return redirect()->route('tasks.index')->with('success', 'Task deleted successfully!');
    }
}
