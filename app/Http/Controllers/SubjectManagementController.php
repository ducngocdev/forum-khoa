<?php

namespace App\Http\Controllers;

use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class SubjectManagementController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->isAdmin(), 403);

        return view('admin.subjects.index', [
            'subjects' => Subject::orderBy('code')->get(),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->isAdmin(), 403);

        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code'))),
        ]);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('subjects', 'code')],
            'name' => ['required', 'string', 'max:255'],
        ]);

        Subject::create($data);

        return redirect()->route('admin.subjects.index')->with('status', 'Đã thêm môn học.');
    }

    public function update(Request $request, Subject $subject)
    {
        abort_unless($request->user()->isAdmin(), 403);

        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code'))),
        ]);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('subjects', 'code')->ignore($subject->getKey())],
            'name' => ['required', 'string', 'max:255'],
        ]);

        $subject->update($data);

        return redirect()->route('admin.subjects.index')->with('status', 'Đã cập nhật môn học.');
    }

    public function destroy(Request $request, Subject $subject)
    {
        abort_unless($request->user()->isAdmin(), 403);

        $code = (string) $subject->getAttribute('code');
        $name = (string) $subject->getAttribute('name');

        DB::transaction(function () use ($subject) {
            $subject->questions()->update(['subject_id' => null]);
            $subject->delete();
        });

        return redirect()->route('admin.subjects.index')->with(
            'status',
            "Đã xóa môn học {$code} · {$name}."
        );
    }
}
