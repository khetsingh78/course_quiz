<?php

namespace App\Http\Controllers;

use App\Models\Quizze;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class QuizzesController extends Controller
{
    public function index(Request $request)
    {
        // $topics = questions::where('subject_id', $request->quiz)->get();
        // return view('admin.quize.index', compact('topics', 'subject'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        // $categories = Category::get();
        // return view('admin.quizzes.create', compact('categories'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // dd($request->all());
        try {

            $request->validate([
                "test_id" => 'required|exists:courses,id',
                "title" => 'required|string|max:255',
                "total_marks" => 'required|integer|min:1',
                "total_questions" => 'required|integer|min:1',
                "duration" => 'required|integer|min:1',
                "islocked" => 'required|boolean',
                "description" => 'required|string',
            ]);


            $test = Quizze::create([
                'course_id' => $request->test_id,
                'name' => $request->title,
                'total_marks' => (int) $request->total_marks,
                'total_questions' => (int) $request->total_questions,
                'duration' => (int) $request->duration,
                'islocked' => (bool) $request->islocked,
                'description' =>  $request->description ?? null,

            ]);


            return redirect()->back()->with("success", "Created successfully.");
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->with("error", $e->validator->errors()->first())->withInput();
        } catch (\Throwable $th) {
            Log::info("Exception" . $th);
            return redirect()->back()->with("error", "Something went wrong.")->withInput();
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Quizze $Quizze) {}

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Quizze $Quizze) //Quizze $Quizze
    {}

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Quizze $quiz)
    {
        try {
            $request->validate([
                "title" => 'required|string|max:255',
                "total_marks" => 'required|integer|min:1',
                "total_questions" => 'required|integer|min:1',
                "duration" => 'required|integer|min:1',
                "islocked" => 'required|boolean',
                "description" => 'required|string',
            ]);

            $currentCount = $quiz->questions()->count();
            $newLimit = (int) $request->total_questions;
            if ($newLimit < $currentCount) {
                return redirect()->back()
                    ->with("error", "Total questions cannot be less than existing questions ({$currentCount}).")
                    ->withInput();
            }

            $quiz->update([
                'name' => $request->title,
                'total_marks' => (int) $request->total_marks,
                'total_questions' => $newLimit,
                'duration' => (int) $request->duration,
                'islocked' => (bool) $request->islocked,
                'description' => $request->description ?? null,
            ]);

            return redirect()->back()->with("success", "Updated successfully.");
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->with("error", $e->validator->errors()->first())->withInput();
        } catch (\Throwable $th) {
            Log::info("Update Quiz Exception" . $th);
            return redirect()->back()->with("error", "Something went wrong.")->withInput();
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Quizze $Quizze, $id)
    {
        // dd($Quizze->first());
        try {

            $Quizze->destroy($id);
            return response()->json([
                'success' => true,
                'message' => 'Deleted successfully.'
            ]);
        } catch (\Throwable $th) {
            Log::info("Delete Course" . $th);
            return response()->json([
                'success' => false,
                'message' => 'Something went wrong.'
            ]);
        }
    }
}
