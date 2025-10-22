<?php

namespace App\Http\Controllers;

use App\Models\CvAnalysis;
use Illuminate\Support\Facades\Auth;
use App\Services\GeminiAIService;
use App\Services\PDFProcessingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Exception;

class CVAnalyzerController extends Controller
{
    private $aiService;
    private $pdfService;

    public function __construct(GeminiAIService $aiService, PDFProcessingService $pdfService)
    {
        $this->aiService = $aiService;
        $this->pdfService = $pdfService;
    }

    public function index()
    {
        return view('cv-analyzer');
    }

    //public function show($id)
    //{
    //    $analysis = CvAnalysis::where('user_id', Auth::id())->findOrFail($id);
//
    //    // Decode JSON jika ada
    //    $decoded = [
    //        'summary' => json_decode($analysis->ai_summary, true) ?? $analysis->ai_summary,
    //        'recommendations' => json_decode($analysis->career_recommendations, true) ?? $analysis->career_recommendations,
    //        'parsed_data' => json_decode($analysis->parsed_data, true),
    //        'extracted_text' => $analysis->extracted_text,
    //    ];
//
    //    return view('cv-detail', ['analysis' => $decoded, 'record' => $analysis]);
    //}
//public function showDetail($id)
//{
//    $cvAnalysis = CvAnalysis::where('id', $id)
//        ->where('user_id', Auth::id())
//        ->firstOrFail();
//
//    // Decode semua data JSON
//    $parsedData = json_decode($cvAnalysis->parsed_data, true) ?? [];
//    $summary = json_decode($cvAnalysis->ai_summary, true) ?? $cvAnalysis->ai_summary;
//    $recommendations = json_decode($cvAnalysis->career_recommendations, true) ?? [];
//
//    // Pastikan summary menjadi string
//    if (is_array($summary)) {
//        $summary = implode(" ", $summary);
//    }
//
//    // Pastikan semua field nested berupa array
//    $analysis = [
//        'overall_score'         => $parsedData['overall_score'] ?? 0,
//        'match_percentage'      => $parsedData['match_percentage'] ?? 0,
//        'summary'               => $summary,
//        'strengths'             => $parsedData['strengths'] ?? [],
//        'weaknesses'            => $parsedData['weaknesses'] ?? [],
//        'missing_skills'        => $parsedData['missing_skills'] ?? [],
//        'detailed_analysis'     => $parsedData['detailed_analysis'] ?? [],
//        'recommendations'       => $recommendations ?? [],
//        'interview_preparation' => $parsedData['interview_preparation'] ?? [],
//        'action_plan'           => $parsedData['action_plan'] ?? [],
//    ];
//
//    return view('cv-detail', compact('analysis'));
//}

public function showDetail($id)
{
    $cvAnalysis = CvAnalysis::where('id', $id)
        ->where('user_id', Auth::id())
        ->firstOrFail();

    $parsedData = json_decode($cvAnalysis->parsed_data, true) ?? [];
    $summary = json_decode($cvAnalysis->ai_summary, true) ?? $cvAnalysis->ai_summary;
    $recommendations = json_decode($cvAnalysis->career_recommendations, true) ?? [];

    if (is_array($summary)) {
        $summary = implode(" ", $summary);
    }

    $analysis = [
        'overall_score'         => $parsedData['overall_score'] ?? 0,
        'match_percentage'      => $parsedData['match_percentage'] ?? 0,
        'summary'               => $summary,
        'strengths'             => $parsedData['strengths'] ?? [],
        'weaknesses'            => $parsedData['weaknesses'] ?? [],
        'missing_skills'        => $parsedData['missing_skills'] ?? [],
        'detailed_analysis'     => $parsedData['detailed_analysis'] ?? [],
        'recommendations'       => $recommendations ?? [],
        'interview_preparation' => $parsedData['interview_preparation'] ?? [],
        'action_plan'           => $parsedData['action_plan'] ?? [],
    ];

    return view('cv-detail', compact('analysis', 'cvAnalysis'));
}


    //public function analyze(Request $request)
    //{
    //    // Validation
    //    $validator = Validator::make($request->all(), [
    //        'cv_file' => 'required|file|mimes:pdf|max:10240',
    //        'job_requirements' => 'required|string|min:50|max:5000'
    //    ]);
//
    //    if ($validator->fails()) {
    //        return back()->withErrors($validator)->withInput();
    //    }
//
    //    try {
    //        // Process PDF
    //        $file = $request->file('cv_file');
    //        $pdfBase64 = $this->pdfService->convertToBase64($file);
//
    //        // Get job requirements
    //        $jobRequirements = $request->input('job_requirements');
//
    //        // Analyze with AI
    //        $analysis = $this->aiService->analyzeCV($pdfBase64, $jobRequirements);
//
    //        // Return results
    //        return view('cv-results', compact('analysis'));
//
    //    } catch (Exception $e) {
    //        return back()
    //            ->with('error', 'Analysis failed: ' . $e->getMessage())
    //            ->withInput();
    //    }
    //}
   public function analyze(Request $request)
{
    $validator = Validator::make($request->all(), [
        'cv_file' => 'required|file|mimes:pdf|max:10240',
        'job_requirements' => 'required|string|min:50|max:5000'
    ]);

    if ($validator->fails()) {
        return back()->withErrors($validator)->withInput();
    }

    try {
        $file = $request->file('cv_file');
        $filename = time() . '_' . $file->getClientOriginalName();
        $path = $file->storeAs('cv_uploads', $filename, 'public');

        $pdfBase64 = $this->pdfService->convertToBase64($file);
        $jobRequirements = $request->input('job_requirements');

        $analysis = $this->aiService->analyzeCV($pdfBase64, $jobRequirements);

        $parsedData = $analysis['parsed_data'] ?? [];

        $parsedData = [
            'overall_score'        => $parsedData['overall_score'] ?? ($analysis['overall_score'] ?? 0),
            'match_percentage'     => $parsedData['match_percentage'] ?? ($analysis['match_percentage'] ?? 0),
            'strengths'            => $parsedData['strengths'] ?? ($analysis['strengths'] ?? []),
            'weaknesses'           => $parsedData['weaknesses'] ?? ($analysis['weaknesses'] ?? []),
            'missing_skills'       => $parsedData['missing_skills'] ?? ($analysis['missing_skills'] ?? []),
            'detailed_analysis'    => $parsedData['detailed_analysis'] ?? ($analysis['detailed_analysis'] ?? []),
            'action_plan'          => $parsedData['action_plan'] ?? ($analysis['action_plan'] ?? []),
            'interview_preparation'=> $parsedData['interview_preparation'] ?? ($analysis['interview_preparation'] ?? []),
        ];

        $summary = $analysis['summary'] ?? '';
        if (is_array($summary)) $summary = implode(" ", $summary);

        $recommendations = $analysis['recommendations'] ?? [];
        if (!is_array($recommendations)) $recommendations = [$recommendations];

        $cvAnalysis = CvAnalysis::create([
            'user_id' => Auth::id(),
            'cv_filename' => $filename,
            'cv_file_path' => 'storage/' . $path,
            'extracted_text' => is_array($analysis['extracted_text'] ?? null)
                ? json_encode($analysis['extracted_text'])
                : ($analysis['extracted_text'] ?? null),

            'parsed_data' => json_encode($parsedData),

            'ai_summary' => $summary,
            'career_recommendations' => json_encode($recommendations),

            'status' => 'completed',
        ]);

        //return view('cv-results', [
        //    'analysis' => array_merge($parsedData, [
        //        'summary' => $summary,
        //        'recommendations' => $recommendations
        //    ]),
        //    'saved' => true
        //]);
        return view('cv-results', [
            'analysis' => array_merge($parsedData, [
                'summary' => $summary,
                'recommendations' => $recommendations
            ]),
            'cvAnalysis' => $cvAnalysis,
            'saved' => true
        ]);


    } catch (Exception $e) {
        return back()
            ->with('error', 'Analysis failed: ' . $e->getMessage())
            ->withInput();
    }
}

public function history()
{
    $analyses = CvAnalysis::where('user_id', Auth::id())
        ->orderBy('created_at', 'desc')
        ->paginate(10);

    return view('cv-history', compact('analyses'));
}

public function saveNotes(Request $request, $cv)
{
    $cvAnalysis = CvAnalysis::findOrFail($cv);
    $cvAnalysis->user_notes = $request->input('user_notes');
    $cvAnalysis->save();

    return response()->json(['message' => 'Notes saved successfully!']);
}


}
