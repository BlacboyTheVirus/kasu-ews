<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class PredictRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // All 27 features required for prediction (excluding outcome_sem from original 28 columns)
            'features' => ['required', 'array', 'size:27'],
            'features.0' => ['required'], // level
            'features.1' => ['required'], // dept
            'features.2' => ['required'], // entry_type
            'features.3' => ['required', 'numeric'], // age
            'features.4' => ['required'], // gender
            'features.5' => ['required', 'numeric'], // courses_reg_proxy
            'features.6' => ['required', 'numeric'], // repeat_course_count
            'features.7' => ['required', 'numeric'], // self_report_mode
            'features.8' => ['required', 'numeric'], // credits_reg_proxy
            'features.9' => ['required', 'numeric'], // load_ratio_proxy
            'features.10' => ['required', 'numeric'], // attendance_proxy_2wks
            'features.11' => ['required', 'numeric'], // ca_missing_count
            'features.12' => ['required'], // study_hours_band
            'features.13' => ['required', 'numeric'], // keeps_timetable_likert
            'features.14' => ['required', 'numeric'], // revise_24h_likert
            'features.15' => ['required', 'numeric'], // past_q_practice_likert
            'features.16' => ['required', 'numeric'], // submit_on_time_likert
            'features.17' => ['required', 'numeric'], // self_efficacy_likert
            'features.18' => ['required'], // commute_time_band
            'features.19' => ['required', 'numeric'], // laptop_yesno
            'features.20' => ['required', 'numeric'], // internet_reliability_likert
            'features.21' => ['required', 'numeric'], // financial_stress_likert
            'features.22' => ['required', 'numeric'], // power_reliability_likert
            'features.23' => ['required', 'numeric'], // sleep_hours_likert
            'features.24' => ['required', 'numeric'], // stress_often_likert
            'features.25' => ['required', 'numeric'], // peer_support_likert
            'features.26' => ['required', 'numeric'], // miss_reason_likert
            'student_identifier' => ['nullable', 'string', 'max:255'],
            'model_id' => ['nullable', 'exists:ml_models,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'features.required' => 'Student features are required for prediction.',
            'features.array' => 'Features must be provided as an array.',
            'features.size' => 'Exactly 27 features must be provided in the correct order: [level, dept, entry_type, age, gender, courses_reg_proxy, repeat_course_count, self_report_mode, credits_reg_proxy, load_ratio_proxy, attendance_proxy_2wks, ca_missing_count, study_hours_band, keeps_timetable_likert, revise_24h_likert, past_q_practice_likert, submit_on_time_likert, self_efficacy_likert, commute_time_band, laptop_yesno, internet_reliability_likert, financial_stress_likert, power_reliability_likert, sleep_hours_likert, stress_often_likert, peer_support_likert, miss_reason_likert]',
            'features.*.required' => 'All feature values are required.',
            'features.*.numeric' => 'Numeric features must contain valid numbers.',
            'student_identifier.string' => 'Student identifier must be a string.',
            'student_identifier.max' => 'Student identifier cannot exceed 255 characters.',
            'model_id.exists' => 'The specified model does not exist.',
        ];
    }
}
