<?php

namespace App\Http\Requests\Web;

use Illuminate\Foundation\Http\FormRequest;

class PredictionFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'student_identifier' => ['nullable', 'string', 'max:255'],
            
            // Basic Demographics
            'level' => ['required', 'in:100,200,300,400'],
            'dept' => ['required', 'string'],
            'entry_type' => ['required', 'string'],
            'age' => ['required', 'integer', 'min:16', 'max:60'],
            'gender' => ['required', 'in:Male,Female'],
            
            // Course and Academic Info
            'courses_reg_proxy' => ['required', 'numeric', 'min:0', 'max:20'],
            'repeat_course_count' => ['required', 'integer', 'min:0', 'max:10'],
            'self_report_mode' => ['required', 'integer', 'in:0,1'],
            'credits_reg_proxy' => ['required', 'numeric', 'min:0', 'max:30'],
            'load_ratio_proxy' => ['required', 'numeric', 'min:0', 'max:2'],
            'attendance_proxy_2wks' => ['required', 'numeric', 'min:0', 'max:14'],
            'ca_missing_count' => ['required', 'integer', 'min:0', 'max:10'],
            
            // Study Habits (Likert scales 1-5)
            'study_hours_band' => ['required', 'in:0-2,3-5,6-8,9+'],
            'keeps_timetable_likert' => ['required', 'integer', 'min:1', 'max:5'],
            'revise_24h_likert' => ['required', 'integer', 'min:1', 'max:5'],
            'past_q_practice_likert' => ['required', 'integer', 'min:1', 'max:5'],
            'submit_on_time_likert' => ['required', 'integer', 'min:1', 'max:5'],
            'self_efficacy_likert' => ['required', 'integer', 'min:1', 'max:5'],
            
            // Infrastructure and Resources
            'commute_time_band' => ['required', 'in:0-30min,31-60min,61-90min,90min+'],
            'laptop_yesno' => ['required', 'integer', 'in:0,1'],
            'internet_reliability_likert' => ['required', 'integer', 'min:1', 'max:5'],
            'financial_stress_likert' => ['required', 'integer', 'min:1', 'max:5'],
            'power_reliability_likert' => ['required', 'integer', 'min:1', 'max:5'],
            
            // Personal Factors
            'sleep_hours_likert' => ['required', 'integer', 'min:1', 'max:5'],
            'stress_often_likert' => ['required', 'integer', 'min:1', 'max:5'],
            'peer_support_likert' => ['required', 'integer', 'min:1', 'max:5'],
            'miss_reason_likert' => ['required', 'integer', 'min:1', 'max:5'],
        ];
    }

    public function messages(): array
    {
        return [
            'level.required' => 'Please select your current academic level.',
            'dept.required' => 'Please select your department.',
            'entry_type.required' => 'Please select your entry type.',
            'age.required' => 'Please enter your age.',
            'age.min' => 'Age must be at least 16 years.',
            'age.max' => 'Age cannot exceed 60 years.',
            'gender.required' => 'Please select your gender.',
            '*.likert.min' => 'Please rate on a scale of 1-5.',
            '*.likert.max' => 'Please rate on a scale of 1-5.',
            'laptop_yesno.required' => 'Please indicate if you have a laptop.',
        ];
    }
}
