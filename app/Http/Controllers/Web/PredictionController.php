<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\PredictionFormRequest;
use App\Models\MLModel;
use App\Services\MLTrainingService;
use Illuminate\View\View;

class PredictionController extends Controller
{
    public function __construct(private readonly MLTrainingService $trainingService) {}

    public function index(): View
    {
        // Get the active model for feature schema
        $model = MLModel::where('is_active', true)->first();

        if (! $model) {
            abort(503, 'No active prediction model available. Please try again later.');
        }

        return view('predict', compact('model'));
    }

    public function store(PredictionFormRequest $request)
    {
        try {
            // Get the active model
            $model = MLModel::where('is_active', true)->first();

            if (! $model) {
                return back()->withErrors(['error' => 'No active prediction model available.']);
            }

            // Prepare features array from form data
            $features = [
                $request->level,
                $request->dept,
                $request->entry_type,
                $request->age,
                $request->gender,
                $request->courses_reg_proxy,
                $request->repeat_course_count,
                $request->self_report_mode,
                $request->credits_reg_proxy,
                // $request->load_ratio_proxy,
                $request->credits_reg_proxy / 24,
                $request->attendance_proxy_2wks,
                $request->ca_missing_count,
                $request->study_hours_band,
                $request->keeps_timetable_likert,
                $request->revise_24h_likert,
                $request->past_q_practice_likert,
                $request->submit_on_time_likert,
                $request->self_efficacy_likert,
                $request->commute_time_band,
                $request->laptop_yesno,
                $request->internet_reliability_likert,
                $request->financial_stress_likert,
                $request->power_reliability_likert,
                $request->sleep_hours_likert,
                $request->stress_often_likert,
                $request->peer_support_likert,
                $request->miss_reason_likert,
            ];

            // Make prediction using ML service
            $predictionResult = $this->trainingService->predict($model, $features);

            // dd($predictionResult);

            return view('predict-result', [
                'prediction' => $predictionResult,
                'model' => $model,
                'student_identifier' => $request->student_identifier,
                'input_data' => $features,
            ]);

        } catch (\Exception $e) {
            return back()->withInput()->withErrors([
                'error' => 'Prediction failed: '.$e->getMessage(),
            ]);
        }
    }
}
