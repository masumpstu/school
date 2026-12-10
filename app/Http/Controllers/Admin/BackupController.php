<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Backup as BackupModel;
use App\Models\Book;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\Product;
use App\Models\Subject;
use App\Services\Backup;
use App\Services\UserAccounts;
use App\Support\Xlsx;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BackupController extends Controller
{
    public function index()
    {
        $backups = BackupModel::orderByDesc('id')->get();
        return view('admin.settings.backup', ['backups' => $backups, 'groups' => Backup::GROUPS]);
    }

    public function create(Request $request)
    {
        $groups = $request->validate(['groups' => 'required|array|min:1', 'groups.*' => 'in:'.implode(',', array_keys(Backup::GROUPS))])['groups'];
        $r = Backup::create($groups);
        BackupModel::create(['file' => $r['file'], 'groups' => $r['groups'], 'size' => $r['size'], 'created_by' => auth()->id(), 'note' => $request->input('note')]);
        activity('Backup created', $r['file']);
        return back()->with('success', __('Backup created successfully.'));
    }

    public function download($id)
    {
        $b = BackupModel::findOrFail($id);
        $path = Backup::dir().'/'.basename($b->file);
        abort_unless(is_file($path), 404);
        return response()->download($path, tenant()->slug.'-'.$b->file);
    }

    public function destroy($id)
    {
        $b = BackupModel::findOrFail($id);
        @unlink(Backup::dir().'/'.basename($b->file));
        $b->delete();
        return back()->with('success', __('Deleted successfully.'));
    }

    public function restore(Request $request)
    {
        $request->validate([
            'backup_id' => 'nullable|integer', 'file' => 'nullable|file|mimes:zip|max:51200',
            'groups' => 'required|array|min:1', 'mode' => 'required|in:merge,replace', 'confirm' => 'accepted',
        ]);
        if ($request->hasFile('file')) {
            $path = $request->file('file')->getRealPath();
        } else {
            $b = BackupModel::findOrFail($request->backup_id);
            $path = Backup::dir().'/'.basename($b->file);
        }
        try {
            $data = Backup::read($path);
            $groups = array_values(array_intersect($request->groups, $data['meta']['groups'] ?? []));
            if (! $groups) {
                throw new \RuntimeException(__('The selected data is not inside this backup file.'));
            }
            $n = Backup::restore($data, $groups, $request->mode);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        activity('Backup restored', implode(',', $groups));
        return back()->with('success', __('Restore completed: :n records.', ['n' => $n]));
    }

    // ---------------------------------------------------------------- Data import
    public const IMPORTS = [
        'students' => ['label' => 'Students', 'columns' => []],
        'teachers' => ['label' => 'Teachers / Employees', 'columns' => ['name', 'name_bn', 'role', 'designation', 'department', 'phone', 'email', 'gender', 'dob', 'blood_group', 'joining_date', 'qualification', 'nid', 'address']],
        'subjects' => ['label' => 'Subjects', 'columns' => ['name', 'name_bn', 'code', 'type']],
        'books' => ['label' => 'Library Books', 'columns' => ['title', 'author', 'isbn', 'publisher', 'category', 'rack_no', 'quantity', 'price']],
        'products' => ['label' => 'Inventory Products', 'columns' => ['name', 'code', 'purchase_price', 'sale_price', 'stock', 'alert_qty']],
    ];

    public function import()
    {
        return view('admin.settings.import', ['types' => self::IMPORTS]);
    }

    public function template(string $type)
    {
        if ($type === 'students') {
            return redirect(t_url('admission/import/template'));
        }
        abort_unless(isset(self::IMPORTS[$type]), 404);
        $sample = [
            'teachers' => ['Abdul Karim', 'আব্দুল করিম', 'teacher', 'Assistant Teacher', 'Science', '01712345678', '', 'male', '1985-01-15', 'B+', '2015-01-01', 'M.Sc', '', 'Dhaka'],
            'subjects' => ['Bangla', 'বাংলা', '101', 'theory'],
            'books' => ['Amar Boi', 'Rabindranath Tagore', '', 'Anupam', 'Literature', 'R-1', '5', '250'],
            'products' => ['A4 Paper Ream', 'P-001', '450', '500', '20', '5'],
        ][$type];
        return Xlsx::download($type.'-import-template.xlsx', self::IMPORTS[$type]['columns'], [$sample]);
    }

    public function importStore(Request $request)
    {
        $data = $request->validate(['type' => 'required|in:teachers,subjects,books,products', 'file' => 'required|file|mimes:xlsx,csv,txt|max:5120']);
        $rows = Xlsx::read($request->file('file')->getRealPath(), $request->file('file')->getClientOriginalExtension());
        $ok = 0;
        $errors = [];
        $date = function ($v) {
            if (is_numeric($v) && $v > 20000) {
                return \Carbon\Carbon::create(1899, 12, 30)->addDays((int) $v)->toDateString();
            }
            return $v ? (strtotime($v) ? date('Y-m-d', strtotime($v)) : null) : null;
        };
        foreach ($rows as $i => $r) {
            try {
                DB::transaction(function () use ($data, $r, $date) {
                    switch ($data['type']) {
                        case 'teachers':
                            if (empty($r['name']) || empty($r['phone'])) {
                                throw new \RuntimeException(__('name and phone are required'));
                            }
                            $role = in_array($r['role'] ?? '', ['teacher', 'accountant', 'librarian', 'receptionist', 'staff'], true) ? $r['role'] : 'teacher';
                            $desig = ! empty($r['designation']) ? Designation::firstOrCreate(['name' => $r['designation']], ['is_teacher' => $role === 'teacher']) : null;
                            $dept = ! empty($r['department']) ? Department::firstOrCreate(['name' => $r['department']]) : null;
                            $e = Employee::create([
                                'emp_id' => next_number('employees', 'emp_id', 'E', 4), 'name' => $r['name'], 'name_bn' => $r['name_bn'] ?? null, 'role' => $role,
                                'designation_id' => $desig?->id, 'department_id' => $dept?->id, 'phone' => $r['phone'], 'email' => $r['email'] ?? null,
                                'gender' => in_array($r['gender'] ?? '', ['male', 'female', 'other']) ? $r['gender'] : null, 'dob' => $date($r['dob'] ?? null),
                                'blood_group' => $r['blood_group'] ?? null, 'joining_date' => $date($r['joining_date'] ?? null), 'qualification' => $r['qualification'] ?? null,
                                'nid' => $r['nid'] ?? null, 'address' => $r['address'] ?? null, 'status' => 'active', 'login_active' => true, 'is_teacher' => $role === 'teacher',
                                'branch_id' => \App\Models\Branch::value('id'),
                            ]);
                            UserAccounts::syncEmployee($e);
                            break;
                        case 'subjects':
                            if (empty($r['name'])) {
                                throw new \RuntimeException(__('name is required'));
                            }
                            Subject::create(['name' => $r['name'], 'name_bn' => $r['name_bn'] ?? null, 'code' => $r['code'] ?? null, 'type' => in_array($r['type'] ?? '', ['theory', 'practical', 'both']) ? $r['type'] : 'theory']);
                            break;
                        case 'books':
                            if (empty($r['title'])) {
                                throw new \RuntimeException(__('title is required'));
                            }
                            $cat = ! empty($r['category']) ? \App\Models\BookCategory::firstOrCreate(['name' => $r['category']]) : null;
                            $q = max(0, (int) ($r['quantity'] ?? 1));
                            Book::create(['title' => $r['title'], 'author' => $r['author'] ?? null, 'isbn' => $r['isbn'] ?? null, 'publisher' => $r['publisher'] ?? null,
                                'book_category_id' => $cat?->id, 'rack_no' => $r['rack_no'] ?? null, 'quantity' => $q, 'available' => $q, 'price' => (float) ($r['price'] ?? 0)]);
                            break;
                        case 'products':
                            if (empty($r['name'])) {
                                throw new \RuntimeException(__('name is required'));
                            }
                            Product::create(['name' => $r['name'], 'code' => $r['code'] ?? null, 'purchase_price' => (float) ($r['purchase_price'] ?? 0),
                                'sale_price' => (float) ($r['sale_price'] ?? 0), 'stock' => (float) ($r['stock'] ?? 0), 'alert_qty' => (float) ($r['alert_qty'] ?? 0)]);
                            break;
                    }
                });
                $ok++;
            } catch (\Throwable $e) {
                $errors[] = __('Row :n: :e', ['n' => $i + 2, 'e' => $e->getMessage()]);
            }
        }
        return back()->with('success', __(':n rows imported.', ['n' => $ok]))->with('import_errors', $errors);
    }
}
