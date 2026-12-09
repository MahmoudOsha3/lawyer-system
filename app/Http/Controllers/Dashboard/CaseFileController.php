<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\CaseFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class CaseFileController extends Controller
{
    public function index()
    {
        //
    }

    public function create()
    {
        //
    }


    public function store(Request $request)
    {
        $request->validate([
            'case_id' => [
                'required',
                Rule::exists('cases', 'id')->where('workspace_id', $request->user()->workspace_id),
            ],
            'file' => 'required|file|max:3072',
            'title' => 'required|string|min:3|max:40'
        ]) ;

        if ($request->hasFile('file')) {
            $uploadedFile = $request->file('file');
            $fileName = Str::uuid() . '.' . $uploadedFile->getClientOriginalExtension();
            $filePath = $request->user()->workspace_id . '/' . $request->case_id . '/' . $fileName;
            $storedPath = $uploadedFile->storeAs(
                dirname($filePath),
                $fileName,
                'private_files'
            );

            if (! $storedPath) {
                throw new \RuntimeException('Unable to store the uploaded case file.');
            }

            try {
                CaseFile::create([
                    'case_id' => $request->case_id,
                    'file' => $filePath,
                    'title' => $request->title,
                ]);
            } catch (Throwable $exception) {
                Storage::disk('private_files')->delete($filePath);
                throw $exception;
            }

            return back()->with('success' , 'تم رفع الملف بنجاح') ;

        }
        return back()->with('success' , 'حدث خطأ في عملية رفع الملف') ;


    }

    public function show(string $id)
    {
        //
    }

    public function edit(string $id)
    {
        //
    }

    public function update(Request $request, string $id)
    {
        //
    }

    public function destroy(CaseFile $caseFile)
    {
        Storage::disk('private_files')->delete($caseFile->file);
        if (Storage::disk('files')->exists($caseFile->file)) {
            Storage::disk('files')->delete($caseFile->file);
        }
        $caseFile->delete();

        return back()->with('success', 'تم حذف المستند بنجاح');
    }

    public function download(CaseFile $caseFile)
    {
        $disk = Storage::disk('private_files')->exists($caseFile->file)
            ? 'private_files'
            : 'files';

        if (! Storage::disk($disk)->exists($caseFile->file)) {
            return back()->with('error', 'الملف غير موجود');
        }
        $fileName = $caseFile->title . '.' . pathinfo($caseFile->file, PATHINFO_EXTENSION);
        return Storage::disk($disk)->download($caseFile->file, $fileName);
    }
}
