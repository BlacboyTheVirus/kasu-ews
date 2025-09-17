<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Academic Risk Prediction</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <meta name="csrf-token" content="{{ csrf_token() }}">
</head>
<body class="bg-gray-50 min-h-screen">
    <div class="max-w-4xl mx-auto py-8 px-4">
        <!-- Header -->
        <div class="text-center mb-8">
            <h1 class="text-3xl font-bold text-gray-900 mb-2">Academic Risk Assessment</h1>
            <p class="text-gray-600">Fill out this form to get your personalized academic risk prediction</p>
        </div>

        <!-- Error Display -->
        @if ($errors->any())
            <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                        </svg>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium text-red-800">Please correct the following errors:</h3>
                        <div class="mt-2 text-sm text-red-700">
                            <ul class="list-disc pl-5 space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- Prediction Form -->
        <form method="POST" action="{{ route('predict.submit') }}" class="bg-white shadow-lg rounded-lg p-6">
            @csrf
            
            <!-- Basic Information Section -->
            <div class="mb-8">
                <h2 class="text-xl font-semibold text-gray-900 mb-4">Basic Information</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="student_identifier" class="block text-sm font-medium text-gray-700 mb-2">Student ID (Optional)</label>
                        <input type="text" id="student_identifier" name="student_identifier" value="{{ old('student_identifier') }}"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500"
                               placeholder="e.g., STUD001">
                    </div>
                    
                    <div>
                        <label for="age" class="block text-sm font-medium text-gray-700 mb-2">Age <span class="text-red-500">*</span></label>
                        <input type="number" id="age" name="age" value="{{ old('age') }}" min="16" max="60" required
                               class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <div>
                        <label for="level" class="block text-sm font-medium text-gray-700 mb-2">Academic Level <span class="text-red-500">*</span></label>
                        <select id="level" name="level" required class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Select Level</option>
                            <option value="100" {{ old('level') == '100' ? 'selected' : '' }}>100 Level</option>
                            <option value="200" {{ old('level') == '200' ? 'selected' : '' }}>200 Level</option>
                            <option value="300" {{ old('level') == '300' ? 'selected' : '' }}>300 Level</option>
                            <option value="400" {{ old('level') == '400' ? 'selected' : '' }}>400 Level</option>
                        </select>
                    </div>
                    
                    <div>
                        <label for="gender" class="block text-sm font-medium text-gray-700 mb-2">Gender <span class="text-red-500">*</span></label>
                        <select id="gender" name="gender" required class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Select Gender</option>
                            <option value="Male" {{ old('gender') == 'Male' ? 'selected' : '' }}>Male</option>
                            <option value="Female" {{ old('gender') == 'Female' ? 'selected' : '' }}>Female</option>
                        </select>
                    </div>
                    
                    <div>
                        <label for="dept" class="block text-sm font-medium text-gray-700 mb-2">Department <span class="text-red-500">*</span></label>
                        <select id="dept" name="dept" required class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Select Department</option>
                            <option value="Computer Science" {{ old('dept') == 'Computer Science' ? 'selected' : '' }}>Computer Science</option>
                            <option value="Mathematics" {{ old('dept') == 'Mathematics' ? 'selected' : '' }}>Mathematics</option>
                            <option value="Physics" {{ old('dept') == 'Physics' ? 'selected' : '' }}>Physics</option>
                            <option value="Chemistry" {{ old('dept') == 'Chemistry' ? 'selected' : '' }}>Chemistry</option>
                            <option value="Biology" {{ old('dept') == 'Biology' ? 'selected' : '' }}>Biology</option>
                            <option value="Engineering" {{ old('dept') == 'Engineering' ? 'selected' : '' }}>Engineering</option>
                            <option value="Business Administration" {{ old('dept') == 'Business Administration' ? 'selected' : '' }}>Business Administration</option>
                            <option value="Economics" {{ old('dept') == 'Economics' ? 'selected' : '' }}>Economics</option>
                            <option value="English" {{ old('dept') == 'English' ? 'selected' : '' }}>English</option>
                            <option value="History" {{ old('dept') == 'History' ? 'selected' : '' }}>History</option>
                        </select>
                    </div>
                    
                    <div>
                        <label for="entry_type" class="block text-sm font-medium text-gray-700 mb-2">Entry Type <span class="text-red-500">*</span></label>
                        <select id="entry_type" name="entry_type" required class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Select Entry Type</option>
                            <option value="UTME" {{ old('entry_type') == 'UTME' ? 'selected' : '' }}>UTME</option>
                            <option value="Direct Entry" {{ old('entry_type') == 'Direct Entry' ? 'selected' : '' }}>Direct Entry</option>
                            <option value="Transfer" {{ old('entry_type') == 'Transfer' ? 'selected' : '' }}>Transfer</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Academic Information Section -->
            <div class="mb-8">
                <h2 class="text-xl font-semibold text-gray-900 mb-4">Academic Information</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="courses_reg_proxy" class="block text-sm font-medium text-gray-700 mb-2">Number of Courses Registered <span class="text-red-500">*</span></label>
                        <input type="number" id="courses_reg_proxy" name="courses_reg_proxy" value="{{ old('courses_reg_proxy') }}" min="0" max="20" required
                               class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <div>
                        <label for="repeat_course_count" class="block text-sm font-medium text-gray-700 mb-2">Number of Repeat Courses <span class="text-red-500">*</span></label>
                        <input type="number" id="repeat_course_count" name="repeat_course_count" value="{{ old('repeat_course_count') }}" min="0" max="10" required
                               class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <div>
                        <label for="credits_reg_proxy" class="block text-sm font-medium text-gray-700 mb-2">Total Credit Units <span class="text-red-500">*</span></label>
                        <input type="number" id="credits_reg_proxy" name="credits_reg_proxy" value="{{ old('credits_reg_proxy') }}" min="0" max="30" step="0.1" required
                               class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <div>
                        <label for="load_ratio_proxy" class="block text-sm font-medium text-gray-700 mb-2">Course Load Ratio <span class="text-red-500">*</span></label>
                        <input type="number" id="load_ratio_proxy" name="load_ratio_proxy" value="{{ old('load_ratio_proxy') }}" min="0" max="2" step="0.1" required
                               class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <div>
                        <label for="attendance_proxy_2wks" class="block text-sm font-medium text-gray-700 mb-2">Classes Attended (Last 2 weeks) <span class="text-red-500">*</span></label>
                        <input type="number" id="attendance_proxy_2wks" name="attendance_proxy_2wks" value="{{ old('attendance_proxy_2wks') }}" min="0" max="14" required
                               class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <div>
                        <label for="ca_missing_count" class="block text-sm font-medium text-gray-700 mb-2">Missing Continuous Assessments <span class="text-red-500">*</span></label>
                        <input type="number" id="ca_missing_count" name="ca_missing_count" value="{{ old('ca_missing_count') }}" min="0" max="10" required
                               class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <div>
                        <label for="self_report_mode" class="block text-sm font-medium text-gray-700 mb-2">Self-Report Mode <span class="text-red-500">*</span></label>
                        <select id="self_report_mode" name="self_report_mode" required class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Select</option>
                            <option value="0" {{ old('self_report_mode') == '0' ? 'selected' : '' }}>No</option>
                            <option value="1" {{ old('self_report_mode') == '1' ? 'selected' : '' }}>Yes</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Study Habits Section -->
            <div class="mb-8">
                <h2 class="text-xl font-semibold text-gray-900 mb-4">Study Habits & Behaviors</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="study_hours_band" class="block text-sm font-medium text-gray-700 mb-2">Daily Study Hours <span class="text-red-500">*</span></label>
                        <select id="study_hours_band" name="study_hours_band" required class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Select Study Hours</option>
                            <option value="0-2" {{ old('study_hours_band') == '0-2' ? 'selected' : '' }}>0-2 hours</option>
                            <option value="3-5" {{ old('study_hours_band') == '3-5' ? 'selected' : '' }}>3-5 hours</option>
                            <option value="6-8" {{ old('study_hours_band') == '6-8' ? 'selected' : '' }}>6-8 hours</option>
                            <option value="9+" {{ old('study_hours_band') == '9+' ? 'selected' : '' }}>9+ hours</option>
                        </select>
                    </div>

                    <div>
                        <label for="keeps_timetable_likert" class="block text-sm font-medium text-gray-700 mb-2">Do you keep to a study timetable? <span class="text-red-500">*</span></label>
                        <select id="keeps_timetable_likert" name="keeps_timetable_likert" required class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Rate 1-5</option>
                            <option value="1" {{ old('keeps_timetable_likert') == '1' ? 'selected' : '' }}>1 - Never</option>
                            <option value="2" {{ old('keeps_timetable_likert') == '2' ? 'selected' : '' }}>2 - Rarely</option>
                            <option value="3" {{ old('keeps_timetable_likert') == '3' ? 'selected' : '' }}>3 - Sometimes</option>
                            <option value="4" {{ old('keeps_timetable_likert') == '4' ? 'selected' : '' }}>4 - Often</option>
                            <option value="5" {{ old('keeps_timetable_likert') == '5' ? 'selected' : '' }}>5 - Always</option>
                        </select>
                    </div>

                    <div>
                        <label for="revise_24h_likert" class="block text-sm font-medium text-gray-700 mb-2">Do you revise within 24 hours? <span class="text-red-500">*</span></label>
                        <select id="revise_24h_likert" name="revise_24h_likert" required class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Rate 1-5</option>
                            <option value="1" {{ old('revise_24h_likert') == '1' ? 'selected' : '' }}>1 - Never</option>
                            <option value="2" {{ old('revise_24h_likert') == '2' ? 'selected' : '' }}>2 - Rarely</option>
                            <option value="3" {{ old('revise_24h_likert') == '3' ? 'selected' : '' }}>3 - Sometimes</option>
                            <option value="4" {{ old('revise_24h_likert') == '4' ? 'selected' : '' }}>4 - Often</option>
                            <option value="5" {{ old('revise_24h_likert') == '5' ? 'selected' : '' }}>5 - Always</option>
                        </select>
                    </div>

                    <div>
                        <label for="past_q_practice_likert" class="block text-sm font-medium text-gray-700 mb-2">Do you practice past questions? <span class="text-red-500">*</span></label>
                        <select id="past_q_practice_likert" name="past_q_practice_likert" required class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Rate 1-5</option>
                            <option value="1" {{ old('past_q_practice_likert') == '1' ? 'selected' : '' }}>1 - Never</option>
                            <option value="2" {{ old('past_q_practice_likert') == '2' ? 'selected' : '' }}>2 - Rarely</option>
                            <option value="3" {{ old('past_q_practice_likert') == '3' ? 'selected' : '' }}>3 - Sometimes</option>
                            <option value="4" {{ old('past_q_practice_likert') == '4' ? 'selected' : '' }}>4 - Often</option>
                            <option value="5" {{ old('past_q_practice_likert') == '5' ? 'selected' : '' }}>5 - Always</option>
                        </select>
                    </div>

                    <div>
                        <label for="submit_on_time_likert" class="block text-sm font-medium text-gray-700 mb-2">Do you submit assignments on time? <span class="text-red-500">*</span></label>
                        <select id="submit_on_time_likert" name="submit_on_time_likert" required class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Rate 1-5</option>
                            <option value="1" {{ old('submit_on_time_likert') == '1' ? 'selected' : '' }}>1 - Never</option>
                            <option value="2" {{ old('submit_on_time_likert') == '2' ? 'selected' : '' }}>2 - Rarely</option>
                            <option value="3" {{ old('submit_on_time_likert') == '3' ? 'selected' : '' }}>3 - Sometimes</option>
                            <option value="4" {{ old('submit_on_time_likert') == '4' ? 'selected' : '' }}>4 - Often</option>
                            <option value="5" {{ old('submit_on_time_likert') == '5' ? 'selected' : '' }}>5 - Always</option>
                        </select>
                    </div>

                    <div>
                        <label for="self_efficacy_likert" class="block text-sm font-medium text-gray-700 mb-2">How confident are you in your academic abilities? <span class="text-red-500">*</span></label>
                        <select id="self_efficacy_likert" name="self_efficacy_likert" required class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Rate 1-5</option>
                            <option value="1" {{ old('self_efficacy_likert') == '1' ? 'selected' : '' }}>1 - Very Low</option>
                            <option value="2" {{ old('self_efficacy_likert') == '2' ? 'selected' : '' }}>2 - Low</option>
                            <option value="3" {{ old('self_efficacy_likert') == '3' ? 'selected' : '' }}>3 - Moderate</option>
                            <option value="4" {{ old('self_efficacy_likert') == '4' ? 'selected' : '' }}>4 - High</option>
                            <option value="5" {{ old('self_efficacy_likert') == '5' ? 'selected' : '' }}>5 - Very High</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Infrastructure & Resources Section -->
            <div class="mb-8">
                <h2 class="text-xl font-semibold text-gray-900 mb-4">Infrastructure & Resources</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="commute_time_band" class="block text-sm font-medium text-gray-700 mb-2">Daily Commute Time <span class="text-red-500">*</span></label>
                        <select id="commute_time_band" name="commute_time_band" required class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Select Commute Time</option>
                            <option value="0-30min" {{ old('commute_time_band') == '0-30min' ? 'selected' : '' }}>0-30 minutes</option>
                            <option value="31-60min" {{ old('commute_time_band') == '31-60min' ? 'selected' : '' }}>31-60 minutes</option>
                            <option value="61-90min" {{ old('commute_time_band') == '61-90min' ? 'selected' : '' }}>61-90 minutes</option>
                            <option value="90min+" {{ old('commute_time_band') == '90min+' ? 'selected' : '' }}>90+ minutes</option>
                        </select>
                    </div>

                    <div>
                        <label for="laptop_yesno" class="block text-sm font-medium text-gray-700 mb-2">Do you have a laptop? <span class="text-red-500">*</span></label>
                        <select id="laptop_yesno" name="laptop_yesno" required class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Select</option>
                            <option value="0" {{ old('laptop_yesno') == '0' ? 'selected' : '' }}>No</option>
                            <option value="1" {{ old('laptop_yesno') == '1' ? 'selected' : '' }}>Yes</option>
                        </select>
                    </div>

                    <div>
                        <label for="internet_reliability_likert" class="block text-sm font-medium text-gray-700 mb-2">Internet Reliability <span class="text-red-500">*</span></label>
                        <select id="internet_reliability_likert" name="internet_reliability_likert" required class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Rate 1-5</option>
                            <option value="1" {{ old('internet_reliability_likert') == '1' ? 'selected' : '' }}>1 - Very Poor</option>
                            <option value="2" {{ old('internet_reliability_likert') == '2' ? 'selected' : '' }}>2 - Poor</option>
                            <option value="3" {{ old('internet_reliability_likert') == '3' ? 'selected' : '' }}>3 - Fair</option>
                            <option value="4" {{ old('internet_reliability_likert') == '4' ? 'selected' : '' }}>4 - Good</option>
                            <option value="5" {{ old('internet_reliability_likert') == '5' ? 'selected' : '' }}>5 - Excellent</option>
                        </select>
                    </div>

                    <div>
                        <label for="power_reliability_likert" class="block text-sm font-medium text-gray-700 mb-2">Power Supply Reliability <span class="text-red-500">*</span></label>
                        <select id="power_reliability_likert" name="power_reliability_likert" required class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Rate 1-5</option>
                            <option value="1" {{ old('power_reliability_likert') == '1' ? 'selected' : '' }}>1 - Very Poor</option>
                            <option value="2" {{ old('power_reliability_likert') == '2' ? 'selected' : '' }}>2 - Poor</option>
                            <option value="3" {{ old('power_reliability_likert') == '3' ? 'selected' : '' }}>3 - Fair</option>
                            <option value="4" {{ old('power_reliability_likert') == '4' ? 'selected' : '' }}>4 - Good</option>
                            <option value="5" {{ old('power_reliability_likert') == '5' ? 'selected' : '' }}>5 - Excellent</option>
                        </select>
                    </div>

                    <div>
                        <label for="financial_stress_likert" class="block text-sm font-medium text-gray-700 mb-2">Financial Stress Level <span class="text-red-500">*</span></label>
                        <select id="financial_stress_likert" name="financial_stress_likert" required class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Rate 1-5</option>
                            <option value="1" {{ old('financial_stress_likert') == '1' ? 'selected' : '' }}>1 - Very Low</option>
                            <option value="2" {{ old('financial_stress_likert') == '2' ? 'selected' : '' }}>2 - Low</option>
                            <option value="3" {{ old('financial_stress_likert') == '3' ? 'selected' : '' }}>3 - Moderate</option>
                            <option value="4" {{ old('financial_stress_likert') == '4' ? 'selected' : '' }}>4 - High</option>
                            <option value="5" {{ old('financial_stress_likert') == '5' ? 'selected' : '' }}>5 - Very High</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Personal Factors Section -->
            <div class="mb-8">
                <h2 class="text-xl font-semibold text-gray-900 mb-4">Personal & Social Factors</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="sleep_hours_likert" class="block text-sm font-medium text-gray-700 mb-2">Quality of Sleep <span class="text-red-500">*</span></label>
                        <select id="sleep_hours_likert" name="sleep_hours_likert" required class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Rate 1-5</option>
                            <option value="1" {{ old('sleep_hours_likert') == '1' ? 'selected' : '' }}>1 - Very Poor</option>
                            <option value="2" {{ old('sleep_hours_likert') == '2' ? 'selected' : '' }}>2 - Poor</option>
                            <option value="3" {{ old('sleep_hours_likert') == '3' ? 'selected' : '' }}>3 - Fair</option>
                            <option value="4" {{ old('sleep_hours_likert') == '4' ? 'selected' : '' }}>4 - Good</option>
                            <option value="5" {{ old('sleep_hours_likert') == '5' ? 'selected' : '' }}>5 - Excellent</option>
                        </select>
                    </div>

                    <div>
                        <label for="stress_often_likert" class="block text-sm font-medium text-gray-700 mb-2">How often do you feel stressed? <span class="text-red-500">*</span></label>
                        <select id="stress_often_likert" name="stress_often_likert" required class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Rate 1-5</option>
                            <option value="1" {{ old('stress_often_likert') == '1' ? 'selected' : '' }}>1 - Never</option>
                            <option value="2" {{ old('stress_often_likert') == '2' ? 'selected' : '' }}>2 - Rarely</option>
                            <option value="3" {{ old('stress_often_likert') == '3' ? 'selected' : '' }}>3 - Sometimes</option>
                            <option value="4" {{ old('stress_often_likert') == '4' ? 'selected' : '' }}>4 - Often</option>
                            <option value="5" {{ old('stress_often_likert') == '5' ? 'selected' : '' }}>5 - Always</option>
                        </select>
                    </div>

                    <div>
                        <label for="peer_support_likert" class="block text-sm font-medium text-gray-700 mb-2">Peer Support Level <span class="text-red-500">*</span></label>
                        <select id="peer_support_likert" name="peer_support_likert" required class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Rate 1-5</option>
                            <option value="1" {{ old('peer_support_likert') == '1' ? 'selected' : '' }}>1 - Very Low</option>
                            <option value="2" {{ old('peer_support_likert') == '2' ? 'selected' : '' }}>2 - Low</option>
                            <option value="3" {{ old('peer_support_likert') == '3' ? 'selected' : '' }}>3 - Moderate</option>
                            <option value="4" {{ old('peer_support_likert') == '4' ? 'selected' : '' }}>4 - High</option>
                            <option value="5" {{ old('peer_support_likert') == '5' ? 'selected' : '' }}>5 - Very High</option>
                        </select>
                    </div>

                    <div>
                        <label for="miss_reason_likert" class="block text-sm font-medium text-gray-700 mb-2">How often do you miss classes for non-academic reasons? <span class="text-red-500">*</span></label>
                        <select id="miss_reason_likert" name="miss_reason_likert" required class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Rate 1-5</option>
                            <option value="1" {{ old('miss_reason_likert') == '1' ? 'selected' : '' }}>1 - Never</option>
                            <option value="2" {{ old('miss_reason_likert') == '2' ? 'selected' : '' }}>2 - Rarely</option>
                            <option value="3" {{ old('miss_reason_likert') == '3' ? 'selected' : '' }}>3 - Sometimes</option>
                            <option value="4" {{ old('miss_reason_likert') == '4' ? 'selected' : '' }}>4 - Often</option>
                            <option value="5" {{ old('miss_reason_likert') == '5' ? 'selected' : '' }}>5 - Always</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Submit Button -->
            <div class="text-center">
                <button type="submit" class="inline-flex items-center px-8 py-3 border border-transparent text-base font-medium rounded-md shadow-sm text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                    <svg class="mr-2 -ml-1 w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                    </svg>
                    Get My Prediction
                </button>
            </div>
        </form>

        <!-- Footer -->
        <div class="text-center mt-8 text-sm text-gray-500">
            <p>Your data is processed securely and used only for generating your academic risk assessment.</p>
        </div>
    </div>
</body>
</html>