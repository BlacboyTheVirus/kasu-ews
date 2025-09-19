# Product Requirements Document (PRD)
## Early Warning Predictive System for KASU Students

### 1. Executive Summary

**Project Name:** Early Warning Predictive System for KASU Students  
**Version:** 2.0  
**Date:** September 17, 2025  
**Author:** System Architect  

**Project Overview:**  
The Early Warning Predictive System is a comprehensive machine learning-powered platform designed to predict academic performance risk for Kaduna State University (KASU) students. The system provides early intervention capabilities to help identify students at risk of academic failure, enabling timely support and intervention. The system uses ensemble machine learning methods with statistical validation to achieve robust prediction accuracy.

**Key Objectives:**
- Predict student academic failure risk using ensemble machine learning algorithms
- Provide administrators and students with actionable insights for academic support
- Enable data-driven decision making for academic interventions
- Create a comprehensive dataset management system for training and validating models
- Implement statistical validation using stratified k-fold cross-validation
- Provide real-time risk assessment with confidence intervals

### 2. Technical Architecture

**Frontend:** FilamentPHP v3 (Admin Panel) + Laravel Blade Templates (Student Portal)  
**Backend:** Laravel 12 Framework  
**Database:** MySQL 8  
**ML Framework:** RubixML v3.0  
**Languages:** PHP 8.4, JavaScript  
**Styling:** Tailwind CSS v4  
**Testing:** Pest v4  
**Statistical Analysis:** Built-in cross-validation and ensemble methods

**Machine Learning Algorithms Used:**
1. **Logistic Regression** - Linear probabilistic classifier
2. **K-Nearest Neighbors (KNN)** - Instance-based learning algorithm
3. **Random Forest** - Ensemble decision tree classifier

**Statistical Validation Methods:**
- Stratified 5-Fold Cross-Validation
- Ensemble Voting with Confidence Weighting
- Multiple Performance Metrics (Accuracy, F1-Score, MCC)
- Risk Band Probability Calibration

### 3. Machine Learning Methodology

#### 3.1 Data Preprocessing Pipeline

**Feature Engineering:**
- **Categorical Encoding:** One-Hot Encoding for categorical variables (department, entry_type, gender)
- **Numerical Conversion:** String-to-numeric conversion with validation
- **Missing Value Handling:** Automatic imputation and validation
- **Feature Scaling:** Applied automatically by individual algorithms as needed

**Data Validation:**
- Stratified sampling to ensure class balance
- Minimum 5% representation for minority class
- Feature schema validation and consistency checks
- Outlier detection and handling

**Binary Classification Mapping:**
```php
// CGPA-based failure threshold (configurable)
if ($outcome_sem <= $fail_threshold) {
    $label = 'Fail';
} else {
    $label = 'Pass';
}
```

#### 3.2 Algorithm Implementation and Statistical Interpretation

**3.2.1 Logistic Regression**
```php
// Configuration
new LogisticRegression(
    batchSize: 100,
    optimizer: new Adam(learningRate: 0.001),
    epochs: 1000
);
```

**Statistical Properties:**
- **Model Type:** Linear probabilistic classifier
- **Output:** Log-odds transformation for probability estimation
- **Advantages:** Interpretable coefficients, probabilistic output
- **Use Case:** Baseline linear relationship modeling

**3.2.2 K-Nearest Neighbors (KNN)**
```php
// Configuration
new KNearestNeighbors(
    k: 5,
    weighted: true  // Distance-weighted voting
);
```

**Statistical Properties:**
- **Model Type:** Instance-based, non-parametric
- **Distance Metric:** Euclidean distance
- **Voting:** Distance-weighted for improved accuracy
- **Advantages:** No training period, adaptive to local patterns
- **Use Case:** Capturing non-linear relationships and local patterns

**3.2.3 Random Forest**
```php
// Configuration
new RandomForest(
    baseLearner: null,  // Default ClassificationTree
    estimators: 100,    // Number of trees
    ratio: 0.2,         // Bootstrap sample ratio
    balanced: true      // Balanced class sampling
);
```

**Statistical Properties:**
- **Model Type:** Ensemble of decision trees
- **Bagging:** Bootstrap aggregating with 20% sample ratio
- **Feature Selection:** Random feature subset at each split
- **Advantages:** Handles overfitting, provides feature importance
- **Use Case:** Robust ensemble prediction with feature interpretation

#### 3.3 Ensemble Method and Statistical Validation

**3.3.1 Stratified K-Fold Cross-Validation**
```php
// Implementation
private function createStratifiedKFolds(Labeled $dataset, int $k = 5): array
{
    // Ensures balanced class distribution across all folds
    // Minimizes variance in performance estimates
    // Provides robust model evaluation
}
```

**Statistical Benefits:**
- **Reduced Variance:** Multiple train/test splits reduce evaluation variance
- **Balanced Evaluation:** Stratification maintains class distribution
- **Robust Metrics:** Multiple fold evaluation provides confidence intervals
- **Model Selection:** Enables comparison of algorithms on same data splits

**3.3.2 Ensemble Voting System**
```php
// Majority voting with probability weighting
$votes = ['Fail' => 0, 'Pass' => 0];
foreach ($predictions as $algorithm => $result) {
    $votes[$result['prediction']]++;
}
$ensemblePrediction = array_keys($votes, max($votes))[0];
```

**Statistical Properties:**
- **Voting Method:** Simple majority with probability averaging
- **Confidence Calculation:** Average failure probability across algorithms
- **Error Reduction:** Ensemble typically outperforms individual classifiers
- **Robustness:** Reduces impact of individual algorithm biases

#### 3.4 Performance Metrics and Statistical Interpretation

**3.4.1 Cross-Validation Metrics**
```php
// Calculated for each algorithm across all folds
$metrics = [
    'accuracy_mean' => $accuracyMean,
    'accuracy_std' => $accuracyStd,
    'f1_macro_mean' => $f1MacroMean,
    'f1_macro_std' => $f1MacroStd,
    'mcc_mean' => $mccMean,
    'mcc_std' => $mccStd,
];
```

**Metric Interpretations:**
- **Accuracy:** Overall correct prediction rate (TP+TN)/(TP+TN+FP+FN)
- **F1-Score (Macro):** Harmonic mean of precision and recall, averaged across classes
- **Matthews Correlation Coefficient (MCC):** Balanced measure considering all confusion matrix elements
- **Standard Deviation:** Measure of metric stability across folds

**3.4.2 Risk Band Calibration**
```php
// Probability-based risk assessment
public function calculateRiskBand(float $failureProbability): string
{
    if ($failureProbability >= 0.70) return 'High';
    if ($failureProbability >= 0.40) return 'Watch';
    return 'Low';
}
```

**Statistical Basis:**
- **High Risk (≥70%):** Strong statistical evidence of failure risk
- **Watch (40-69%):** Moderate risk requiring monitoring
- **Low (<40%):** Minimal risk with high confidence

### 4. CGPA Prediction and Grade Band Classification

#### 4.1 GPA Scale and Band System

**KASU Grading System (5.0 Scale):**
- **First Class:** ≥ 3.50 CGPA
- **Second Class Upper:** 3.00 - 3.49 CGPA  
- **Second Class Lower:** 2.50 - 2.99 CGPA
- **Third Class:** 2.00 - 2.49 CGPA
- **Fail:** < 2.00 CGPA

#### 4.2 GPA Estimation Algorithm

```php
private function estimateGPAFromClassification(
    string $prediction, 
    float $failProbability, 
    float $failThreshold
): float {
    if ($prediction === 'Pass') {
        $passConfidence = 1.0 - $failProbability;
        $gpaRange = 5.0 - $failThreshold;
        $estimatedGPA = $failThreshold + ($passConfidence * $gpaRange);
        return min(5.0, max($failThreshold + 0.01, $estimatedGPA));
    } else {
        $estimatedGPA = $failThreshold * (1.0 - $failProbability);
        return max(0.0, min($failThreshold - 0.01, $estimatedGPA));
    }
}
```

**Statistical Interpretation:**
- **Pass Predictions:** GPA scaled between threshold and 5.0 based on confidence
- **Fail Predictions:** GPA scaled between 0.0 and threshold based on failure probability
- **Confidence Mapping:** Higher confidence correlates with more extreme GPA estimates

### 5. Feature Schema and Data Structure

#### 5.1 Feature Specification Table (27 Features + Target Variable)

The following table provides a comprehensive specification of all features used in the Early Warning Predictive System:

| # | Field Name | Type | Allowed Range/Values | Categories/Description |
|---|------------|------|---------------------|------------------------|
| 1 | `level` | Categorical | 100, 200, 300, 400, 500 | Academic year levels |
| 2 | `dept` | Categorical | 94 departments | Accounting, Agricultural Economics, Agricultural Extension, Anatomic Pathology, Animal Science, Arabic, Architecture, Banking and Finance, Biochemistry, Biological Sciences, Biotechnology, Broadcasting, Building, Business Administration, Chemical Pathology, Christian Religious Studies, Clinical Pharmacology, Clinical Pharmacy, Community Medicine, Computer Engineering, Criminology and Security Studies, Crop Protection, Crop Science, Economics, Ed Food Nutrition, Education and Arabic, Education and Biology, Education and Chemistry, Education and CRS, Education and Economics, Education and English Language, Education and Geography, Education and Hausa, Education and Islamic Studies, Education and Mathematics, Education and Physics, Electrical and Electronics Engineering, English, Entrepreneurship, Environmental Management, Environmental Standards, Estate Management, French, Geography and Sustainability Studies, Geology, Geophysics, Haematology and Blood Transfusion, Hausa, History and Strategic Studies, Human Anatomy, Human Physiology, Informatics, Intelligent Computing, Internal Medicine, Industrial Relations & Personnel Management, International Relations & Diplomacy, Islamic Studies, Journalism and Media Studies, Library and Information Sciences, Linguistics, Marketing, Mass Communication, Mathematics, Mechanical Engineering, Medical Biochemistry, Medical Laboratory Science, Medical Microbiology and Parasitology, Microbiology, Nursing, Obstetrics and Gynaecology, Ophthalmology, Pharmaceutical and Medicinal Chemistry, Pharmaceutics and Industrial Pharmacy, Pharmacognosy Drug Development, Pharmacology and Toxicology, Pharmaceutical Microbiology and Biotechnology, Physics, Physiotherapy, Plant Protection, Political Science, Procurement & Supply Chain Management, Public Administration, Pure and Applied Chemistry, Quantity Surveying, Sociology, Soil Science, Statistics, Theater Arts, Pediatrics, Psychiatry, Radiography, Radiology, Secured Computing, Surgery |
| 3 | `entry_type` | Categorical | UTME, DE, Transfer | UTME (Unified Tertiary Matriculation Examination), DE (Direct Entry), Transfer |
| 4 | `age` | Numeric | 16-60 | Student age in years |
| 5 | `gender` | Binary | Male, Female | Student gender |
| 6 | `courses_reg_proxy` | Numeric | 0-20 | Number of courses registered in current semester |
| 7 | `repeat_course_count` | Numeric | 0-10 | Number of courses being repeated |
| 8 | `self_report_mode` | Binary | 0, 1 | Self-reporting behavior (0=No, 1=Yes) |
| 9 | `credits_reg_proxy` | Numeric | 0-30 | Total credit units registered |
| 10 | `load_ratio_proxy` | Numeric | 0.0-2.0 | Course load ratio (calculated as credits_reg_proxy/24) |
| 11 | `attendance_proxy_2wks` | Likert 1-5 | 1, 2, 3, 4, 5 | Attendance rate over 2 weeks (1=Very Poor, 2=Poor, 3=Average, 4=Good, 5=Excellent) |
| 12 | `ca_missing_count` | Numeric | 0-10 | Number of missing continuous assessments |
| 13 | `study_hours_band` | Likert 1-5 | 1, 2, 3, 4, 5 | Daily study hours (1=<2hrs, 2=2-4hrs, 3=4-6hrs, 4=6-8hrs, 5=>8hrs) |
| 14 | `keeps_timetable_likert` | Likert 1-5 | 1, 2, 3, 4, 5 | Adherence to study schedule (1=Never, 2=Rarely, 3=Sometimes, 4=Often, 5=Always) |
| 15 | `revise_24h_likert` | Likert 1-5 | 1, 2, 3, 4, 5 | Revision within 24 hours (1=Never, 2=Rarely, 3=Sometimes, 4=Often, 5=Always) |
| 16 | `past_q_practice_likert` | Likert 1-5 | 1, 2, 3, 4, 5 | Past question practice frequency (1=Never, 2=Rarely, 3=Sometimes, 4=Often, 5=Always) |
| 17 | `submit_on_time_likert` | Likert 1-5 | 1, 2, 3, 4, 5 | Assignment submission timeliness (1=Never, 2=Rarely, 3=Sometimes, 4=Often, 5=Always) |
| 18 | `self_efficacy_likert` | Likert 1-5 | 1, 2, 3, 4, 5 | Academic self-confidence (1=Very Low, 2=Low, 3=Moderate, 4=High, 5=Very High) |
| 19 | `commute_time_band` | Categorical | 1, 2, 3, 4, 5 | Daily commute time (1=<30min, 2=30-60min, 3=1-2hrs, 4=2-3hrs, 5=>3hrs) |
| 20 | `laptop_yesno` | Binary | 0, 1 | Access to laptop/computer (0=No, 1=Yes) |
| 21 | `internet_reliability_likert` | Likert 1-5 | 1, 2, 3, 4, 5 | Internet connectivity quality (1=Very Poor, 2=Poor, 3=Average, 4=Good, 5=Excellent) |
| 22 | `financial_stress_likert` | Likert 1-5 | 1, 2, 3, 4, 5 | Financial stress level (1=Very High, 2=High, 3=Moderate, 4=Low, 5=Very Low) |
| 23 | `power_reliability_likert` | Likert 1-5 | 1, 2, 3, 4, 5 | Electricity reliability (1=Very Poor, 2=Poor, 3=Average, 4=Good, 5=Excellent) |
| 24 | `sleep_hours_likert` | Likert 1-5 | 1, 2, 3, 4, 5 | Sleep quality/duration (1=<4hrs, 2=4-5hrs, 3=6-7hrs, 4=8hrs, 5=>8hrs) |
| 25 | `stress_often_likert` | Likert 1-5 | 1, 2, 3, 4, 5 | General stress frequency (1=Always, 2=Often, 3=Sometimes, 4=Rarely, 5=Never) |
| 26 | `peer_support_likert` | Likert 1-5 | 1, 2, 3, 4, 5 | Peer support availability (1=Very Low, 2=Low, 3=Moderate, 4=High, 5=Very High) |
| 27 | `miss_reason_likert` | Likert 1-5 | 1, 2, 3, 4, 5 | Absenteeism reason severity (1=Very Serious, 2=Serious, 3=Moderate, 4=Minor, 5=Trivial) |
| **Target** | `outcome_sem` | Numeric | 0.0-5.0 | Semester CGPA on 5.0 scale |

#### 5.2 Feature Categories Summary

| Category | Feature Count | Features |
|----------|---------------|----------|
| **Demographic** | 5 | level, dept, entry_type, age, gender |
| **Academic Performance** | 6 | courses_reg_proxy, repeat_course_count, self_report_mode, credits_reg_proxy, load_ratio_proxy, attendance_proxy_2wks, ca_missing_count |
| **Study Behavior (Likert)** | 6 | study_hours_band, keeps_timetable_likert, revise_24h_likert, past_q_practice_likert, submit_on_time_likert, self_efficacy_likert |
| **Environmental (Likert/Binary)** | 10 | commute_time_band, laptop_yesno, internet_reliability_likert, financial_stress_likert, power_reliability_likert, sleep_hours_likert, stress_often_likert, peer_support_likert, miss_reason_likert |
| **Total Features** | **27** | Excluding target variable |

#### 5.3 Data Type Distribution

| Data Type | Count | Percentage |
|-----------|-------|------------|
| Likert Scale (1-5) | 15 | 55.6% |
| Numeric (Continuous) | 6 | 22.2% |
| Categorical | 4 | 14.8% |
| Binary (0/1) | 2 | 7.4% |
| **Total** | **27** | **100%** |

#### 5.4 Database Schema

**Datasets Table:**
```sql
CREATE TABLE datasets (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) UNIQUE NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    filename VARCHAR(255) NOT NULL,
    file_path TEXT NOT NULL,
    columns_count INT NOT NULL,
    rows_count INT NOT NULL,
    columns_info JSON,
    feature_names JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

**ML Models Table:**
```sql
CREATE TABLE ml_models (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    dataset_id BIGINT,
    holdout_value DECIMAL(3,2) DEFAULT 0.20,
    fail_label VARCHAR(50) NOT NULL,
    training_accuracy DECIMAL(5,4),
    is_active BOOLEAN DEFAULT FALSE,
    risk_bands JSON,
    feature_schema JSON,
    model_path TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (dataset_id) REFERENCES datasets(id)
);
```

### 6. User Interface and Experience

#### 6.1 Student Prediction Portal

**Public Interface Features:**
- Clean, responsive design using Tailwind CSS v4
- No authentication required for student access
- Real-time form validation
- Mobile-optimized interface

**Prediction Results Display:**
- **Pass/Fail Status:** Large, color-coded display (Green for Pass, Red for Fail)
- **Visual Icons:** Checkmark for Pass, X for Fail
- **Predicted CGPA:** Estimated GPA on 5.0 scale
- **Grade Band:** Expected academic classification
- **Risk Assessment:** Color-coded risk level (Low=Green, Watch=Amber, High=Red)
- **Confidence Score:** Statistical confidence in prediction
- **Recommendations:** Personalized academic advice based on risk level

#### 6.2 Administrative Interface (FilamentPHP)

**Dataset Management:**
- Upload and validate CSV datasets
- View dataset statistics and preview
- Manage multiple datasets with versioning

**Model Training:**
- Configure training parameters
- Monitor training progress
- View cross-validation results and performance metrics
- Compare algorithm performance

**Prediction Management:**
- Bulk prediction capabilities
- Individual student prediction interface
- Prediction history and analytics
- Model performance monitoring

### 7. Statistical Validation and Performance

#### 7.1 Model Evaluation Methodology

**Cross-Validation Strategy:**
- **Method:** Stratified 5-Fold Cross-Validation
- **Purpose:** Robust performance estimation with reduced variance
- **Implementation:** Balanced class distribution across all folds

**Performance Metrics:**
```php
// Comprehensive evaluation metrics
$evaluation = [
    'accuracy' => $accuracy->score($predictions, $labels),
    'f1_macro' => $this->calculateMacroF1Score($predictions, $labels),
    'mcc' => $mcc->score($predictions, $labels),
    'confusion_matrix' => $confusionMatrix->generate($predictions, $labels)
];
```

#### 7.2 Expected Performance Benchmarks

**Target Performance Metrics:**
- **Overall Accuracy:** > 85%
- **F1-Score (Macro):** > 0.80
- **Matthews Correlation Coefficient:** > 0.70
- **Precision (Fail Class):** > 0.80
- **Recall (Fail Class):** > 0.85

**Statistical Significance:**
- Cross-validation standard deviation < 0.05 for accuracy
- Consistent performance across all 5 folds
- Balanced performance across both classes (Pass/Fail)

### 8. Implementation Architecture

#### 8.1 Model Training Pipeline

**Training Process Flow:**
1. **Data Ingestion:** CSV upload with validation
2. **Preprocessing:** Feature encoding and validation
3. **Cross-Validation:** Stratified k-fold evaluation
4. **Model Training:** Train all three algorithms
5. **Performance Evaluation:** Calculate comprehensive metrics
6. **Model Persistence:** Save trained models in RBX format
7. **Ensemble Configuration:** Set up voting system

**File Storage Structure:**
```
storage/app/
├── datasets/
│   └── [dataset-name].csv
├── models/
│   ├── [model-slug]-logistic_regression.rbx
│   ├── [model-slug]-knn.rbx
│   └── [model-slug]-random_forest.rbx
```

#### 8.2 Prediction Pipeline

**Real-Time Prediction Flow:**
1. **Input Validation:** Validate 27 feature inputs
2. **Preprocessing:** Apply same transformations as training
3. **Model Loading:** Load all three trained algorithms
4. **Ensemble Prediction:** Run all algorithms and aggregate results
5. **Risk Assessment:** Calculate probability-based risk bands
6. **GPA Estimation:** Estimate CGPA from classification results
7. **Result Formatting:** Present user-friendly results

### 9. Security and Privacy

#### 9.1 Data Protection

**Student Privacy:**
- No persistent storage of personal identifiers
- Optional student ID field for tracking
- Secure data transmission (HTTPS)
- Minimal data collection principle

**Data Security:**
- Encrypted database connections
- Secure file storage with proper permissions
- Input validation and sanitization
- SQL injection prevention

#### 9.2 Model Security

**Model Protection:**
- Binary model files (.rbx) with access controls
- Version control for model updates
- Backup and recovery procedures
- Audit logging for model changes

### 10. Testing and Validation

#### 10.1 Statistical Testing

**Model Validation:**
- Cross-validation with multiple random seeds
- Holdout test set validation
- Statistical significance testing
- Bias and fairness evaluation

**Performance Testing:**
- Load testing for concurrent users
- Response time optimization
- Memory usage monitoring
- Database query optimization

#### 10.2 User Acceptance Testing

**Interface Testing:**
- Admin panel functionality
- Student portal usability
- Mobile responsiveness
- Accessibility compliance

**Accuracy Validation:**
- Compare predictions with actual outcomes
- Monitor prediction drift over time
- Validate risk band calibration
- User feedback integration

### 11. Deployment and Monitoring

#### 11.1 Production Environment

**System Requirements:**
- PHP 8.4+ with required extensions
- MySQL 8.0+ with adequate storage
- Web server (Nginx/Apache) with SSL
- Redis for caching and session management

**Performance Targets:**
- Prediction response time: < 2 seconds
- Model training time: < 10 minutes for 100k records
- System uptime: > 99.5%
- Concurrent users: 100+ simultaneous

#### 11.2 Monitoring and Maintenance

**System Monitoring:**
- Application performance metrics
- Model prediction accuracy tracking
- System resource utilization
- Error tracking and alerting

**Model Maintenance:**
- Regular model retraining schedules
- Performance degradation detection
- Data drift monitoring
- Continuous improvement based on feedback

### 12. Research and Academic Contributions

#### 12.1 Methodological Contributions

**Novel Approaches:**
- Ensemble method combining three distinct algorithm types
- Probability-based risk band calibration
- Real-time CGPA estimation from binary classification
- Comprehensive feature engineering for academic prediction

**Statistical Rigor:**
- Stratified cross-validation for robust evaluation
- Multiple performance metrics for comprehensive assessment
- Confidence interval reporting for predictions
- Bias detection and mitigation strategies

#### 12.2 Practical Applications

**Educational Impact:**
- Early intervention system for at-risk students
- Data-driven academic advisory support
- Resource allocation optimization
- Academic policy informed by predictive analytics

**Scalability:**
- Framework adaptable to other universities
- Configurable feature sets and thresholds
- Multi-institutional deployment capability
- Integration with existing student information systems

### 13. Future Research Directions

#### 13.1 Advanced ML Techniques

**Potential Enhancements:**
- Deep learning models for complex pattern recognition
- Time series analysis for longitudinal student tracking
- Natural language processing for qualitative feedback analysis
- Reinforcement learning for adaptive intervention strategies

#### 13.2 Extended Applications

**Broader Scope:**
- Course-specific performance prediction
- Graduation likelihood estimation
- Career path recommendation systems
- Academic resource optimization

### 14. Conclusion

The Early Warning Predictive System represents a comprehensive application of machine learning techniques to educational data analysis. The system demonstrates:

- **Statistical Rigor:** Through stratified cross-validation and ensemble methods
- **Practical Utility:** Via user-friendly interfaces and actionable insights
- **Technical Innovation:** Using modern PHP ML frameworks and statistical validation
- **Academic Impact:** Enabling data-driven educational interventions

The implementation provides a robust foundation for academic performance prediction while maintaining statistical validity and practical usability for educational institutions.

---

**Technical Specifications Summary:**

| Component | Specification |
|-----------|---------------|
| Framework | Laravel 12 + FilamentPHP v3 |
| ML Library | RubixML v3.0 |
| Algorithms | Logistic Regression, KNN, Random Forest |
| Validation | Stratified 5-Fold Cross-Validation |
| Performance | >85% Accuracy, >0.80 F1-Score |
| Features | 27 Student Academic/Behavioral Features |
| Scale | 5.0 CGPA Scale with Grade Bands |
| Interface | Web-based Admin + Student Portals |
| Security | HTTPS, Input Validation, Access Controls |

---

*This document serves as the comprehensive technical and methodological reference for the Early Warning Predictive System for KASU Students. All development work and research documentation should reference and align with the specifications outlined in this PRD.*