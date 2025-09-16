# Product Requirements Document (PRD)
## Early Warning Predictive System for KASU Students

### 1. Executive Summary

**Project Name:** Early Warning Predictive System for KASU Students  
**Version:** 1.0  
**Date:** September 10, 2025  
**Author:** System Architect  

**Project Overview:**  
The Early Warning Predictive System is a machine learning-powered platform designed to predict academic performance risk for Kaduna State University (KASU) students. The system provides early intervention capabilities to help identify students at risk of academic failure, enabling timely support and intervention.

**Key Objectives:**
- Predict student academic failure risk using machine learning algorithms
- Provide administrators with actionable insights for student support
- Enable data-driven decision making for academic interventions
- Create a comprehensive dataset management system for training models

### 2. Technical Architecture

**Frontend:** FilamentPHP v4 (Admin Panel) + Student Portal  
**Backend:** Laravel 12 Framework  
**Database:** MySQL 8  
**ML Framework:** RubixML  
**Languages:** PHP 8.4, JavaScript/TypeScript  
**Styling:** Tailwind CSS v4  
**Testing:** Pest v4  

**Algorithms Used:**
- Logistic Regression
- K-Nearest Neighbors (KNN)
- Random Forest

### 3. User Personas

**Primary Users:**
1. **Academic Administrators** - University staff managing student academic performance
2. **Academic Advisors** - Faculty providing student support and guidance
3. **Students** - End users accessing their risk predictions and recommendations

**Secondary Users:**
1. **System Administrators** - Technical staff managing the platform
2. **Data Analysts** - Staff analyzing prediction trends and model performance

### 4. Core Features & Requirements

#### 4.1 Authentication & Access Control

**Admin Authentication:**
- Secure login system for administrative users
- Role-based access control (Admin, Advisor, Viewer)
- Session management and security features

**Student Access:**
- Public-facing student portal
- No authentication required for students to view their predictions
- Secure data handling for student information

#### 4.2 Dataset Management

**4.2.1 Dataset Upload & Storage**
- **File Format:** CSV files only
- **Storage Location:** `storage/app/datasets/`
- **Unique Naming:** Each dataset must have a unique name
- **Validation:** File format validation and data integrity checks

**4.2.2 Dataset Information Display**
After upload, the system displays:
- Complete field/column listing
- Total column count
- Total row count
- Data preview (first 20 rows)
- Data type detection for each column
- Dataset CSV file fields:

  ```json
   {
  "self_report_mode": 1,
  "level": 2,
  "dept": "Mathematics",
  "entry_type": "UTME",
  "gender": "Male",
  "course_reg_proxy": 5,
  "repeat_course_count": 0
  "prior_cgpa_band": 2,
  "credits_reg_proxy": 21,
  "load_ratio_proxy": 0.88,
  "attendance_proxy_2wks": 4,
  "missed_ca_count_selfrep": 1,
  "ca_missing_selfrep": 1,
  "study_hours_band": 3,
  "keeps_timetable_likert": 4,
  "revise_24h_likert": 3,
  "past_q_practice_likert": 3,
  "submit_on_time_likert": 4,
  "self_efficacy_likert": 3,
  "commute_time_band": 2,
  "laptop_yesno": 1,
  "internet_reliability_likert": 3,
  "financial_stress_likert": 4,
  "power_reliability_likert": 3,
  "sleep_hours_likert": 4,
  "stress_often_likert": 3,
  "peer_support_likert": 4,
  "miss_reason_likert": 3,
  "outcome_sem": 2
  }

  
The "outcome_sem" is the featured field (outcome after prediction). It will be excluded from prediction process.


**4.2.3 Dataset Table Structure**
```sql
datasets:
- id (primary key)
- name (unique, string)
- slug (unique, generated from name)
- filename (stored file name)
- file_path (full storage path)
- columns_count (integer)
- rows_count (integer)
- columns_info (JSON - field names, types)
- created_at
- updated_at
```

#### 4.3 Training Model Management

**4.3.1 Model Creation Form**
- **Dataset Selection:** Dropdown list of all available datasets
- **Model Name:** Unique identifier (auto-generates slug)
- **Holdout Value:** Float (0.1-0.9) for train/test split
- **Fail Label:** Threshold value for failure classification
- **Risk Band Configuration:** Based on probability thresholds. 



**4.3.2 Risk Band Logic**
```php
if ($pFail >= 0.70) return 'High-risk';
if ($pFail >= 0.40) return 'Watch';
else return 'Low';
```
These thresholds are configurable per model.


**4.3.3 Model Training Process**
1. **Data Preprocessing:**
   - Binary mapping based on fail_label
   - Train-test split (default 80/20). 
   - Optional k-fold CV (default 5).
   - One-Hot Encoding for categorical features like "dept" and "entry_type" is automatically performed.
   - Z-Score Standardization for numerical features

2. **Algorithm Training:**
   - Logistic Regression with Adam optimizer
   - K-Nearest Neighbors (k=5, Euclidean distance)
   - Random Forest (500 trees, 80% sample rate)

3. **Model Persistence:**
   - File format: `.rbx` (RubixML binary format)
   - Naming convention: `{slug}-{algorithm}.rbx`
   - Storage location: `storage/app/models/`
   - Examples: `my-first-lr.rbx`, `my-first-knn.rbx`, `my-first-rf.rbx`

4. **Model Metadata Storage:**
   - Training accuracy calculation
   - Feature schema preservation
   - Binary mapping configuration

**4.3.4 Model Activation Logic**
- Only one model can be active (`isActive = true`) at a time
- First saved model automatically becomes active
- Setting a model as active deactivates all others
- Active model is used for all predictions

**4.3.5 Models Table Structure**
```sql
models:
- id (primary key)
- name (string)
- slug (unique, string)
- dataset_id (foreign key to datasets)
- holdout_value (float)
- fail_label (string/numeric)
- training_accuracy (float)
- isActive (boolean, default false)
- risk_bands (JSON configuration) 
- feature_schema (JSON)
- created_at
- updated_at
```

The risk_band sample 
```json
  {
    "thresholds": {
        "high": 0.70,
        "watch": 0.40
    }
}
````
The Feature schema Json sample
```json
{
    "feature_names": [
        "dept",
        "level",
        "entry_type",
        "age",
        "gender",
        "courses_reg_proxy",
        "repeat_course_count",
        "prior_cgpa_band",
        "self_report_mode",
        "credits_reg_proxy",
        "load_ratio_proxy",
        "attendance_proxy_2wks",
        "missed_ca_count_selfrep",
        "ca_missing_selfrep",
        "study_hours_band",
        "keeps_timetable_likert",
        "revise_24h_likert",
        "past_q_practice_likert",
        "submit_on_time_likert",
        "self_efficacy_likert",
        "commute_time_band",
        "laptop_yesno",
        "internet_reliability_likert",
        "financial_stress_likert",
        "power_reliability_likert",
        "sleep_hours_likert",
        "stress_often_likert",
        "peer_support_likert",
        "miss_reason_likert"
]
}
```

#### 4.4 Prediction System

**4.4.1 Admin Prediction Interface**
Two input methods with toggle functionality:

1. **JSON Textarea Input:**
   - Raw JSON data input
   - Bulk prediction capability
   - Format validation

2. **Form-based Input:**
   - Dynamic form fields based on active model schema
   - Field validation and type checking
   - User-friendly interface for single predictions

Sample prediction payload for student data:

```json
   {
    "self_report_mode": 1,
    "level": 2,
    "dept": "Mathematics",
    "entry_type": "UTME",
    "gender": "Male",
    "course_reg_proxy": 5,
    "repeat_course_count": 0
    "prior_cgpa_band": 2,
    "credits_reg_proxy": 21,
    "load_ratio_proxy": 0.88,
    "attendance_proxy_2wks": 4,
    "missed_ca_count_selfrep": 1,
    "ca_missing_selfrep": 1,
    "study_hours_band": 3,
    "keeps_timetable_likert": 4,
    "revise_24h_likert": 3,
    "past_q_practice_likert": 3,
    "submit_on_time_likert": 4,
    "self_efficacy_likert": 3,
    "commute_time_band": 2,
    "laptop_yesno": 1,
    "internet_reliability_likert": 3,
    "financial_stress_likert": 4,
    "power_reliability_likert": 3,
    "sleep_hours_likert": 4,
    "stress_often_likert": 3,
    "peer_support_likert": 4,
    "miss_reason_likert": 3
    
}
```

One-Hot Encoding for categorical features like "dept" and "entry_type" is automatically performed.

Sample response after prediction:

```json
{
    "result": {
        "logistic_regression": {
            "p_fail": 0,
            "p_pass": 1,
            "risk": "Low",
            "label": "Pass"
        },

        "knn": {
            "p_fail": 0.4,
            "p_pass": 0.6,
            "risk": "Watch",
            "label": "Pass"
        },

        "random_forest": {
            "p_fail": 0.4057,
            "p_pass": 0.5943,
            "risk": "Watch",
            "label": "Pass"
        }
    }
}
```

**4.4.2 Prediction Process**
1. Load active model (isActive = true)
2. Retrieve model's feature schema
3. Validate input data against schema
4. Load all three algorithm files:
   - `{slug}-lr.rbx` (Logistic Regression)
   - `{slug}-knn.rbx` (K-Nearest Neighbors) 
   - `{slug}-rf.rbx` (Random Forest)
5. Run prediction pipeline for each algorithm
6. Calculate probabilities and risk bands
7. Store prediction results

**4.4.3 Prediction Results**
For each algorithm, return:
- **Probability of Failure (p_fail):** 0.0 - 1.0
- **Probability of Success (p_pass):** 1.0 - p_fail
- **Risk Band:** High-risk, Watch, or Low
- **Binary Prediction:** Fail or Pass (threshold: 0.5)

**4.4.4 Predictions Table Structure**
```sql
predictions:
- id (primary key)
- model_id (foreign key to models)
- student_identifier (string, optional)
- input_data (JSON)
- logistic_regression_result (JSON)
- knn_result (JSON)
- random_forest_result (JSON)
- ensemble_prediction (string)
- risk_level (string)
- created_at
- updated_at
```

#### 4.5 Student-Facing Portal

**4.5.1 Public Access Interface**
- No authentication required
- Clean, intuitive design
- Mobile-responsive layout
- Clear risk communication

**4.5.2 Student Prediction Form**
- Simple form matching model schema
- Real-time validation
- Clear instructions for each field
- Privacy-focused design

**4.5.3 Results Display**
- Risk level visualization
- Clear explanation of results
- Actionable recommendations
- Resource links for support

### 5. Technical Implementation Details

#### 5.1 Laravel Queue Integration
- Model training as background jobs
- Queue monitoring and failure handling
- Progress tracking for long-running operations

#### 5.2 File Storage Management
- Organized directory structure
- File cleanup for old models
- Storage space monitoring
- Backup and recovery procedures

#### 5.3 API Integration (Future)
- RESTful API for external integrations
- Rate limiting and authentication
- Comprehensive API documentation
- Webhook support for real-time updates

### 6. Data Flow Architecture

```
1. Dataset Upload → Validation → Storage → Metadata Extraction
2. Model Training → Algorithm Pipeline → Model Persistence → Activation
3. Prediction Request → Data Validation → Model Loading → Ensemble Prediction → Result Storage
4. Student Query → Input Form → Prediction API → Result Display
```

### 7. Security & Privacy Requirements

**Data Protection:**
- Encryption of sensitive student data
- Secure file storage with access controls
- Regular security audits and updates
- GDPR/privacy compliance measures

**Access Control:**
- Multi-factor authentication for admin users
- Role-based permissions system
- Audit logging for all administrative actions
- Session security and timeout management

### 8. Performance Requirements

**Response Times:**
- Dataset upload: < 30 seconds for files up to 50MB
- Model training: < 10 minutes for datasets up to 100k records
- Single prediction: < 2 seconds
- Batch predictions: < 30 seconds for up to 1000 records

**Scalability:**
- Support for multiple concurrent users
- Horizontal scaling capability
- Database optimization for large datasets
- Efficient model storage and retrieval

### 9. Testing Strategy

**Unit Testing:**
- Model training algorithms
- Prediction accuracy validation
- Data validation functions
- File upload and storage operations

**Integration Testing:**
- End-to-end prediction workflows
- API endpoint functionality
- Database operations and transactions
- Queue processing and job handling

**User Acceptance Testing:**
- Admin interface usability
- Student portal functionality
- Prediction accuracy validation
- Performance under load

### 10. Deployment & Infrastructure

**Environment Requirements:**
- PHP 8.4+ with required extensions
- MySQL 8.0+ database
- Redis for caching and queues
- Web server (Apache/Nginx)
- SSL certificate for secure connections

**Deployment Pipeline:**
- Automated testing suite
- Staging environment validation
- Blue-green deployment strategy
- Database migration management
- Model file deployment procedures

### 11. Monitoring & Maintenance

**System Monitoring:**
- Application performance metrics
- Model prediction accuracy tracking
- System resource utilization
- Error tracking and alerting

**Model Maintenance:**
- Regular model retraining schedules
- Performance degradation detection
- A/B testing for model improvements
- Dataset quality monitoring

### 12. Success Metrics

**Technical KPIs:**
- Model prediction accuracy > 85%
- System uptime > 99.5%
- Average response time < 2 seconds
- Zero data security incidents

**Business KPIs:**
- Early intervention success rate
- Student retention improvement
- Academic advisor productivity gains
- Data-driven decision adoption rate

### 13. Implementation Timeline

**Phase 1 (Weeks 1-4):** Core Infrastructure
- Database schema implementation
- Basic admin authentication
- Dataset upload functionality
- FilamentPHP admin panel setup

**Phase 2 (Weeks 5-8):** ML Pipeline
- Model training implementation
- RubixML integration
- Algorithm pipeline development
- Model storage and management

**Phase 3 (Weeks 9-12):** Prediction System
- Prediction interface development
- Student portal creation
- API development
- Testing and optimization

**Phase 4 (Weeks 13-16):** Production Deployment
- Security hardening
- Performance optimization
- Documentation completion
- User training and deployment

### 14. Risk Assessment & Mitigation

**Technical Risks:**
- Model accuracy concerns → Comprehensive testing and validation
- Performance bottlenecks → Load testing and optimization
- Data quality issues → Robust validation and cleaning procedures

**Business Risks:**
- Low user adoption → User training and support programs
- Privacy concerns → Transparent privacy policies and security measures
- Inaccurate predictions → Continuous model monitoring and improvement

### 15. Future Enhancements

**Phase 2 Features:**
- Advanced ensemble methods
- Real-time model retraining
- Mobile application development
- Advanced analytics dashboard

**Phase 3 Features:**
- Multi-university support
- AI-powered intervention recommendations
- Predictive analytics for course selection
- Integration with learning management systems

---

**Approval & Sign-off:**

| Role | Name | Date | Signature |
|------|------|------|-----------|
| Product Owner | [To be filled] | [Date] | [Signature] |
| Technical Lead | [To be filled] | [Date] | [Signature] |
| Academic Stakeholder | [To be filled] | [Date] | [Signature] |


*** Sample API code
Just for learning purposes, here is a sample API code:
```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Rubix\ML\Classifiers\ClassificationTree;
use Rubix\ML\CrossValidation\Metrics\Accuracy;
use Rubix\ML\Datasets\Labeled;
use Rubix\ML\Datasets\Unlabeled;
use Rubix\ML\Extractors\CSV as RubixCSV;
use Rubix\ML\NeuralNet\CostFunctions\CrossEntropy;
use Rubix\ML\NeuralNet\Optimizers\Adam;
use Rubix\ML\Pipeline;
use Rubix\ML\Serializers\RBX;

use Rubix\ML\Transformers\OneHotEncoder;
use Rubix\ML\Transformers\ZScaleStandardizer;
use Rubix\ML\Classifiers\LogisticRegression;
use Rubix\ML\Classifiers\KNearestNeighbors;
use Rubix\ML\Classifiers\RandomForest;
use Rubix\ML\Kernels\Distance\Euclidean;
use Rubix\ML\PersistentModel;
use Rubix\ML\Persisters\Filesystem;

class MLController extends Controller
{
    private string $modelDir = 'models';
    private string $schemaFile = 'models/schema.json';

    public function train(Request $request)
    {
        $request->validate([
            //'file' => 'required|file|mimes:csv,txt',
            'model_name' => 'required|string',
            'fail_label' => 'nullable' // e.g. "0" or "Fail" or "2"
        ]);

        $modelName = Str::slug($request->input('model_name'));
        $failLabel = $request->input('fail_label', '0'); // default: 0 means Fail

       // $path = $request->file('file')->store('datasets');
        $abs  = storage_path('app/datasets/kasu.csv');

        // Load CSV via Rubix extractor
        $csv = new RubixCSV($abs, true);
        $samples = [];
        $labels  = [];
        $featureNames = [];

        foreach ($csv as $i => $row) {
            if ($i === 0) {
                $featureNames = array_keys($row);
            }

            if (!array_key_exists('outcome_sem', $row)) {
                return response()->json(['error' => 'CSV must include outcome_sem column'], 422);
            }

            $y = (string)$row['outcome_sem'];
            unset($row['outcome_sem']);

            // Keep only numeric features; cast to float
            $x = array_map(static fn($v) => is_numeric($v) ? (float)$v : (float)($v ?? 0), $row);


            // Binary mapping
            $labels[]  = ($y <= $failLabel) ? 'Fail' : 'Pass';


            // Binary map: any value equal to fail_label => "Fail", else "Pass"
            //$label = ((string)$y === (string)$failLabel) ? 'Fail' : 'Pass';

            $samples[] = $x;

        }

        $dataset = new Labeled($samples, $labels);

        // Shared preprocessing
        $makePipeline = function ($estimator) {
            return new Pipeline([ new OneHotEncoder(), new ZScaleStandardizer() ], $estimator);
        };

        // Build 3 estimators
        $pipelines = [
           // 'logreg' => $makePipeline(new LogisticRegression()),
            'logreg' => $makePipeline(new LogisticRegression(50, new Adam(0.001), 1e-4, 1000, 1e-4, 5, new CrossEntropy())),
            'knn'    => $makePipeline(new KNearestNeighbors(5, false, new Euclidean())),
            'rf'     => $makePipeline(new RandomForest(new ClassificationTree(10), 500, 0.8, false)),
        ];

        // Persist each as .rbx
        foreach ($pipelines as $key => $pipeline) {
            $pm = new PersistentModel(
                $pipeline,
                new Filesystem(storage_path('app/'.$this->modelDir."/".$modelName."-".$key.".rbx"), false, new RBX())
            );
            $pm->train($dataset);

            $metric = new Accuracy();
            $predictions = $pm->predict($dataset);
            $accuracy = $metric->score($predictions, $dataset->labels());

            $pm->save();
        }

        // Save schema and metadata for prediction order and fail_label
        $schema = [
            'feature_names' => array_values(array_filter($featureNames, fn($n) => $n !== 'outcome_sem')),
            'fail_label'    => (string)$failLabel,
        ];
        Storage::put($this->schemaFile, json_encode($schema, JSON_PRETTY_PRINT));

        return response()->json([
            'message' => 'Models trained and saved',
            'models'  => [
               'logreg' => $this->modelDir.'/logreg.rbx',
                'knn'    => $this->modelDir.'/knn.rbx',
                'rf'     => $this->modelDir.'/rf.rbx',

                'accuracy' => round($accuracy, 4)
            ],
            'schema'  => $schema,
        ]);
    }

    public function predict(Request $request)
    {
        // Load schema
        if (!Storage::exists($this->schemaFile)) {
            return response()->json(['error' => 'Models not trained yet'], 400);
        }
        $schema = json_decode(Storage::get($this->schemaFile), true);
        $featureNames = $schema['feature_names'] ?? [];
        $failLabel    = 'Fail'; // model labels are "Fail" and "Pass"

        // Validate inputs contain all required keys (allow missing; Imputer will fill)
        $payload = $request->all();
        if (!is_array($payload)) {
            return response()->json(['error' => 'Invalid JSON'], 422);
        }

        // Reorder inputs to training schema, cast numeric
        $row = [];
        foreach ($featureNames as $name) {
            $val = $payload[$name] ?? null;
            $row[] = is_numeric($val) ? (float)$val : (float)($val ?? 0);
        }

        $dataset = new Unlabeled([$row]);

        $load = function (string $key) {
            $file = storage_path('app/models/'.'my-first-'.$key.'.rbx');
            if (!file_exists($file)) {
                throw new \RuntimeException("Model $key not found");
            }
            return PersistentModel::load(new Filesystem($file, true, new RBX()));
        };

        $models = [
            'logistic_regression' => 'logreg',
            'knn'                 => 'knn',
            'random_forest'       => 'rf',
        ];

        $out = [];
        foreach ($models as $label => $fname) {
            $model = $load($fname);

            // Probability of each class
            $probs = $model->proba($dataset)[0] ?? [];
            $pFail = isset($probs[$failLabel]) ? (float)$probs[$failLabel] : 0.0;

            $risk = $this->riskBand($pFail);
            $pred = ($pFail >= 0.5) ? 'Fail' : 'Pass';

            $out[$label] = [
                'p_fail' => round($pFail, 4),
                'p_pass' => round(1.0 - $pFail, 4),
                'risk'   => $risk,
                'label'  => $pred,
            ];
        }

        return response()->json([
            'result'  => $out,
            'used_schema' => $featureNames,
        ]);
    }

    private function riskBand(float $pFail): string
    {
        if ($pFail >= 0.70) return 'High-risk';
        if ($pFail >= 0.40) return 'Watch';
        return 'Low';
    }
}
```

*** Sample CSV file
```csv
dept,level,entry_type,age,gender,courses_reg_proxy,repeat_course_count,prior_cgpa_band,self_report_mode,credits_reg_proxy,load_ratio_proxy,attendance_proxy_2wks,missed_ca_count_selfrep,ca_missing_selfrep,study_hours_band,keeps_timetable_likert,revise_24h_likert,past_q_practice_likert,submit_on_time_likert,self_efficacy_likert,commute_time_band,laptop_yesno,internet_reliability_likert,financial_stress_likert,power_reliability_likert,sleep_hours_likert,stress_often_likert,peer_support_likert,miss_reason_likert,outcome_sem
6,4,1,24,1,5,0,4,1,17,0.71,4,0,0,1,2,2,2,5,4,1,1,4,3,2,2,2,4,3,4
6,4,1,25,1,4,1,4,1,24,1.00,3,1,1,1,1,1,1,1,3,2,1,5,2,3,2,5,3,1,4
7,2,1,16,2,8,1,4,1,8,0.33,5,0,0,2,5,4,5,5,5,4,0,5,3,2,5,2,5,3,4
4,3,1,21,2,13,1,2,1,24,1.00,5,3,3,1,1,5,3,4,3,3,0,3,5,5,5,3,5,1,2
6,4,1,21,1,5,1,4,1,23,0.96,5,0,0,2,3,2,3,5,5,2,1,5,3,5,3,3,5,4,4
6,2,1,19,1,12,0,3,1,24,1.00,5,0,0,1,1,1,3,5,5,2,0,3,4,5,3,3,3,2,3
6,1,1,25,1,5,0,3,1,15,0.63,5,0,0,1,1,1,1,1,1,1,1,1,5,1,1,5,1,5,3
7,2,1,19,2,8,0,5,1,21,0.88,5,1,1,1,1,2,1,5,4,2,0,1,5,3,5,5,1,5,5
9,2,1,23,1,8,1,3,1,70,2.92,3,1,1,3,2,4,3,1,1,4,0,2,5,3,1,3,3,3,3
9,2,1,20,2,10,0,5,1,22,0.92,5,0,0,1,3,2,2,5,5,3,1,4,4,5,4,4,3,1,5
9,2,1,20,2,9,0,5,1,24,1.00,5,0,0,2,2,2,5,5,3,2,1,3,3,2,5,2,3,1,5
4,3,1,26,2,2,0,5,1,12,0.50,1,0,0,1,3,3,2,5,5,2,0,3,3,3,3,3,3,3,5
3,3,1,25,2,9,1,4,1,24,1.00,5,0,0,1,1,2,4,4,5,3,0,3,5,5,5,5,3,5,4
9,2,1,20,2,11,0,3,1,24,1.00,3,0,0,1,3,4,2,5,5,3,0,3,3,4,5,3,2,3,3
```

---

*This document serves as the comprehensive technical and business requirements for the Early Warning Predictive System for KASU Students. All development work should reference and align with the specifications outlined in this PRD.*
