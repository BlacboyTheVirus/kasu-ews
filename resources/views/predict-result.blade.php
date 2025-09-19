<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prediction Results - KASU Early Warning System</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen">
    <div class="container mx-auto px-4 py-8">
        <!-- Header -->
        <div class="text-center mb-8">
            <h1 class="text-3xl font-bold text-gray-900 mb-2">Academic Performance Prediction Results</h1>
            <p class="text-gray-600">Kaduna State University Early Warning System</p>
        </div>

        <!-- Student Identifier -->
        @if($student_identifier)
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-2">Student Information</h2>
            <p class="text-gray-700"><strong>Student ID:</strong> {{ $student_identifier }}</p>
        </div>
        @endif

        <!-- Main Prediction Results -->
        <div class="grid md:grid-cols-2 gap-6 mb-8">
            <!-- Academic Performance Prediction -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-xl font-semibold text-gray-900 mb-4">Academic Performance Prediction</h2>

                @if(isset($prediction['prediction']))
                    @php
                        $passFail = $prediction['prediction'];
                        $estimatedGPA = $prediction['estimated_gpa'] ?? null;
                        $confidence = $prediction['confidence'] ?? 0;

                        // Determine colors and icons based on Pass/Fail
                        $isPass = $passFail === 'Pass';
                        $textColor = $isPass ? 'text-green-600' : 'text-red-600';
                        $bgColor = $isPass ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800';
                        $iconColor = $isPass ? 'text-green-500' : 'text-red-500';

                        // GPA Band calculation based on 5.0 scale
                        $gpaBand = 'N/A';
                        if ($estimatedGPA) {
                            if ($estimatedGPA >= 4.50) $gpaBand = 'First Class (≥ 4.50)';
                            elseif ($estimatedGPA >= 3.00) $gpaBand = 'Second Class Upper (3.50 - 4.49)';
                            elseif ($estimatedGPA >= 2.50) $gpaBand = 'Second Class Lower (2.50 - 3.59)';
                            elseif ($estimatedGPA >= 2.00) $gpaBand = 'Third Class (2.00 - 2.49)';
                            else $gpaBand = 'Fail (< 2.00)';
                        }
                    @endphp

                    <div class="text-center mb-4">
                        <!-- Pass/Fail Display with Icon -->
                        <div class="flex items-center justify-center mb-3">
                            @if($isPass)
                                <svg class="w-12 h-12 {{ $iconColor }} mr-3" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                </svg>
                            @else
                                <svg class="w-12 h-12 {{ $iconColor }} mr-3" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                                </svg>
                            @endif
                            <div class="text-4xl font-bold {{ $textColor }}">{{ $passFail }}</div>
                        </div>

                        <div class="inline-block px-4 py-2 rounded-full {{ $bgColor }} font-medium mb-3">
                            {{ $isPass ? 'Expected to Pass' : 'At Risk of Failure' }}
                        </div>
                    </div>

                    @if($estimatedGPA)
                    <div class="space-y-2 text-center">
                        <div class="text-sm text-gray-600">
                            <strong>Predicted CGPA:</strong> {{ number_format($estimatedGPA, 2) }}/5.0
                        </div>
                        <div class="text-sm text-gray-600">
                            <strong>Expected Grade Band:</strong> {{ $gpaBand }}
                        </div>
                        <div class="text-sm text-gray-600">
                            <strong>Confidence:</strong> {{ number_format((1 - $confidence) * 100, 1) }}%
                        </div>
                    </div>
                    @endif
                @else
                    <div class="text-center text-gray-500">
                        <p>Prediction data not available</p>
                    </div>
                @endif
            </div>

            <!-- Risk Assessment -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-xl font-semibold text-gray-900 mb-4">Risk Assessment</h2>

                @if(isset($prediction['prediction']))
                    @php
                        $riskBand = $prediction['risk_band'] ?? 'Unknown';
                        //$riskBand = "watch";


                        // Determine colors and messages based on risk band
                        switch (strtolower($riskBand)) {
                            case 'low':
                                $riskColor = 'text-green-600';
                                $riskBg = 'bg-green-50 border-green-200';
                                $riskMessage = 'Student is well able to make slight changes to improve academic performance.';
                                break;
                            case 'watch':
                                $riskColor = 'text-amber-600';
                                $riskBg = 'bg-amber-50 border-amber-200';
                                $riskMessage = 'Student may need some support to  turn around the situation for good academic standing.';
                                break;
                            case 'high-risk':
                                $riskColor = 'text-red-600';
                                $riskBg = 'bg-red-50 border-red-200';
                                $riskMessage = 'Student requires immediate and critical intervention and support to improve academic performance.';
                                break;
                            default:
                                $riskColor = 'text-gray-600';
                                $riskBg = 'bg-gray-50 border-gray-200';
                                $riskMessage = 'Risk assessment not available.';
                        }
                    @endphp

                    <div class="border rounded-lg p-4 {{ $riskBg }}">
                        <div class="text-center">
                            <div class="text-2xl font-bold {{ $riskColor }} mb-2">{{ ucfirst($riskBand) }}</div>
                            <p class="text-sm text-gray-600">
                                {{ $riskMessage }}
                            </p>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <!-- Model Information -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <h2 class="text-xl font-semibold text-gray-900 mb-4">Model Information</h2>
            <div class="grid md:grid-cols-3 gap-4 text-sm">
                <div>
                    <span class="font-medium text-gray-700">Model Name:</span>
                    <span class="text-gray-900">{{ $model->name ?? 'N/A' }}</span>
                </div>
                <div>
                    <span class="font-medium text-gray-700">Training Accuracy:</span>
                    <span class="text-gray-900">{{ isset($model->training_accuracy) ? number_format(floatval($model->training_accuracy) * 100, 1) . '%' : 'N/A' }}</span>
                </div>

                <div>
                    <span class="font-medium text-gray-700">Training Date:</span>
                    <span class="text-gray-900">{{ isset($model->created_at) ? $model->created_at->format('D, d M Y H:i:s') : 'N/A' }}</span>
                </div>
            </div>
        </div>

        <!-- Recommendations -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <h2 class="text-xl font-semibold text-gray-900 mb-4">Recommendations</h2>

            @if(isset($prediction['prediction']))
                @php
                    $passFail = $prediction['prediction'];
                    $estimatedGPA = $prediction['estimated_gpa'] ?? null;
                @endphp

                @if($passFail === 'Pass' && $riskBand != "watch" )
                    <div class="space-y-2 text-green-700">
                        <p>• Continue with your current study habits and academic approach</p>
                        <p>• Consider mentoring other students who may need help</p>
                        <p>• Explore advanced courses or research opportunities</p>
                        <p>• Maintain good work-life balance to sustain performance</p>
                    </div>
                @elseif($passFail === 'Pass' && $riskBand == "watch" )
                    <div class="space-y-2 text-yellow-700">
                        <p>• Review and improve your study schedule and time management</p>
                        <p>• Seek help from lecturers during office hours</p>
                        <p>• Form or join study groups with classmates</p>
                        <p>• Consider academic counseling services</p>
                        <p>• Focus on areas where you're struggling the most</p>
                    </div>
                @else
                    <div class="space-y-2 text-red-700">
                        <p>• <strong>Immediate action required:</strong> Contact your academic advisor</p>
                        <p>• Attend all classes and participate actively</p>
                        <p>• Utilize university tutoring and support services</p>
                        <p>• Create a structured daily study routine</p>
                        <p>• Address any personal issues affecting your studies</p>
                        <p>• Consider reducing course load if permitted</p>
                    </div>
                @endif
            @endif
        </div>

        <!-- Important Notice -->
        <div class="bg-blue-50 border border-blue-200 rounded-lg p-6 mb-6">
            <h3 class="text-lg font-semibold text-blue-900 mb-2">Important Notice</h3>
            <p class="text-blue-800 text-sm">
                This prediction is based on machine learning analysis of academic patterns and should be used as guidance only.
                Your actual performance may vary based on many factors not captured in this model. For personalized academic
                support, please contact your academic advisor or the Student Success Center.
            </p>
        </div>

        <!-- Actions -->
        <div class="text-center space-x-4">
            <a href="{{ route('predict.form') }}"
               class="inline-block bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition-colors">
                Make Another Prediction
            </a>
            <button onclick="window.print()"
                    class="inline-block bg-gray-600 text-white px-6 py-3 rounded-lg hover:bg-gray-700 transition-colors">
                Print Results
            </button>
        </div>

        <!-- Footer -->
        <div class="text-center mt-8 pt-6 border-t border-gray-200">
            <p class="text-gray-500 text-sm">
                Kaduna State University Early Warning System &copy; {{ date('Y') }}
            </p>
        </div>
    </div>
</body>
</html>
