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
                        $predictionValue = floatval($prediction['prediction']);
                        $bgColor = $predictionValue >= 3.0 ? 'bg-green-100 text-green-800' : 
                                  ($predictionValue >= 2.0 ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800');
                        $performance = $predictionValue >= 3.0 ? 'Excellent' : 
                                      ($predictionValue >= 2.5 ? 'Good' : 
                                      ($predictionValue >= 2.0 ? 'Fair' : 'Poor'));
                    @endphp
                    
                    <div class="text-center mb-4">
                        <div class="text-4xl font-bold text-gray-900 mb-2">{{ number_format($predictionValue, 2) }}</div>
                        <div class="inline-block px-4 py-2 rounded-full {{ $bgColor }} font-medium">
                            {{ $performance }} Performance
                        </div>
                    </div>
                    
                    <div class="text-sm text-gray-600 text-center">
                        Predicted CGPA: {{ number_format($predictionValue, 2) }}/4.0
                    </div>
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
                        $riskLevel = $prediction['prediction'] >= 2.5 ? 'Low Risk' : 
                                    ($prediction['prediction'] >= 2.0 ? 'Medium Risk' : 'High Risk');
                        $riskColor = $prediction['prediction'] >= 2.5 ? 'text-green-600' : 
                                    ($prediction['prediction'] >= 2.0 ? 'text-yellow-600' : 'text-red-600');
                        $riskBg = $prediction['prediction'] >= 2.5 ? 'bg-green-50 border-green-200' : 
                                 ($prediction['prediction'] >= 2.0 ? 'bg-yellow-50 border-yellow-200' : 'bg-red-50 border-red-200');
                    @endphp
                    
                    <div class="border rounded-lg p-4 {{ $riskBg }}">
                        <div class="text-center">
                            <div class="text-2xl font-bold {{ $riskColor }} mb-2">{{ $riskLevel }}</div>
                            <p class="text-sm text-gray-600">
                                @if($prediction['prediction'] >= 2.5)
                                    Student is performing well and is unlikely to face academic difficulties.
                                @elseif($prediction['prediction'] >= 2.0)
                                    Student may need some support to maintain good academic standing.
                                @else
                                    Student requires immediate intervention and support to improve academic performance.
                                @endif
                            </p>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <!-- Model Information -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <h2 class="text-xl font-semibold text-gray-900 mb-4">Model Information</h2>
            <div class="grid md:grid-cols-2 gap-4 text-sm">
                <div>
                    <span class="font-medium text-gray-700">Model Name:</span>
                    <span class="text-gray-900">{{ $model->name ?? 'N/A' }}</span>
                </div>
                <div>
                    <span class="font-medium text-gray-700">Training Accuracy:</span>
                    <span class="text-gray-900">{{ isset($model->training_accuracy) ? number_format(floatval($model->training_accuracy) * 100, 1) . '%' : 'N/A' }}</span>
                </div>
            </div>
        </div>

        <!-- Recommendations -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <h2 class="text-xl font-semibold text-gray-900 mb-4">Recommendations</h2>
            
            @if(isset($prediction['prediction']))
                @if($prediction['prediction'] >= 2.5)
                    <div class="space-y-2 text-green-700">
                        <p>• Continue with your current study habits and academic approach</p>
                        <p>• Consider mentoring other students who may need help</p>
                        <p>• Explore advanced courses or research opportunities</p>
                        <p>• Maintain good work-life balance to sustain performance</p>
                    </div>
                @elseif($prediction['prediction'] >= 2.0)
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