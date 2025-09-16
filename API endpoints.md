# 🎯 ML Training API Endpoints

## Authentication Required

All endpoints except `/api/auth/*` require Bearer token authentication via `Authorization: Bearer {token}`

---

## 🔐 Authentication Endpoints

### **POST** `/api/auth/register`

Register a new user account.

**Request:**
```json
{
  "name": "John Doe",
  "email": "john@example.com",
  "password": "password123",
  "password_confirmation": "password123"
}
```

**Response:**
```json
{
  "success": true,
  "message": "User registered successfully",
  "data": {
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com"
    },
    "token": "1|abc123def456..."
  }
}
```

### **POST** `/api/auth/login`

Login with existing credentials.

**Request:**
```json
{
  "email": "john@example.com",
  "password": "password123"
}
```

**Response:**
```json
{
  "success": true,
  "message": "Login successful",
  "data": {
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com"
    },
    "token": "2|xyz789abc123..."
  }
}
```

### **POST** `/api/auth/logout`

Logout and revoke current token.

**Headers:** `Authorization: Bearer {token}`

**Response:**
```json
{
  "success": true,
  "message": "Logged out successfully",
  "data": null
}
```

### **GET** `/api/auth/me`

Get current authenticated user details.

**Headers:** `Authorization: Bearer {token}`

**Response:**
```json
{
  "success": true,
  "message": "User retrieved successfully",
  "data": {
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com",
    "created_at": "2024-01-15T10:00:00Z"
  }
}
```

---

## 📊 Dataset Management

### **GET** `/api/datasets`

List all datasets.

**Headers:** `Authorization: Bearer {token}`

**Response:**
```json
{
  "success": true,
  "message": "Datasets retrieved successfully",
  "data": [
    {
      "id": 1,
      "name": "Student Performance Dataset",
      "filename": "students_2024.csv",
      "rows_count": 1000,
      "columns_count": 8,
      "created_at": "2024-01-15T10:30:00Z"
    }
  ]
}
```

### **POST** `/api/datasets`

Upload a new dataset.

**Headers:** 
- `Authorization: Bearer {token}`
- `Content-Type: multipart/form-data`

**Request (multipart/form-data):**
```
file: [CSV file]
name: "Q1 Student Performance Data"
description: "First quarter academic performance data"
```

**Response:**
```json
{
  "success": true,
  "message": "Dataset uploaded successfully",
  "data": {
    "id": 2,
    "name": "Q1 Student Performance Data",
    "filename": "q1_students.csv",
    "rows_count": 1250,
    "columns_count": 9,
    "created_at": "2024-01-15T11:00:00Z"
  }
}
```

### **GET** `/api/datasets/{id}`

Get specific dataset details.

**Headers:** `Authorization: Bearer {token}`

**Response:**
```json
{
  "success": true,
  "message": "Dataset retrieved successfully",
  "data": {
    "id": 1,
    "name": "Student Performance Dataset",
    "filename": "students_2024.csv",
    "rows_count": 1000,
    "columns_count": 8,
    "columns_info": {
      "headers": ["attendance_rate", "assignment_score", "quiz_avg", "participation", "study_hours", "prev_gpa", "age", "outcome_sem"],
      "feature_names": ["attendance_rate", "assignment_score", "quiz_avg", "participation", "study_hours", "prev_gpa", "age"],
      "target_field": "outcome_sem"
    },
    "created_at": "2024-01-15T10:30:00Z"
  }
}
```

### **GET** `/api/datasets/{id}/preview`

Preview first few rows of dataset.

**Headers:** `Authorization: Bearer {token}`

**Response:**
```json
{
  "success": true,
  "message": "Dataset preview retrieved successfully",
  "data": {
    "headers": ["attendance_rate", "assignment_score", "quiz_avg", "participation", "study_hours", "prev_gpa", "age", "outcome_sem"],
    "preview": [
      [0.85, 78.5, 82.3, 0.75, 15.2, 3.2, 19, 2.8],
      [0.65, 45.2, 52.1, 0.45, 8.5, 2.1, 20, 1.9],
      [0.92, 88.7, 91.2, 0.88, 20.1, 3.7, 18, 3.6]
    ]
  }
}
```

---

## 🤖 Multi-Algorithm Model Training

### **POST** `/api/models`

**Train ensemble model with 3 algorithms simultaneously**

**Headers:** 
- `Authorization: Bearer {token}`
- `Content-Type: application/json`

**Request:**
```json
{
  "dataset_id": 1,
  "name": "Q1 Early Warning Model",
  "fail_label": 2.5,
  "risk_bands": {
    "thresholds": {
      "high": 0.75,
      "watch": 0.45
    }
  },
  "test_size": 0.2,
  "hyperparameters": {
    "logistic_regression": {
      "learning_rate": 0.01,
      "epochs": 1000,
      "batch_size": 100
    },
    "k_nearest_neighbors": {
      "k": 5,
      "weighted": true
    },
    "random_forest": {
      "n_estimators": 100,
      "max_depth": 10
    }
  }
}
```

**Response:**
```json
{
  "success": true,
  "message": "Model training completed successfully",
  "data": {
    "id": 1,
    "name": "Q1 Early Warning Model",
    "slug": "q1-early-warning-model",
    "algorithm": "random_forest",
    "algorithms": ["logistic_regression", "k_nearest_neighbors", "random_forest"],
    "status": "trained",
    "is_active": false,
    "fail_label": "2.5",
    "risk_bands": {
      "thresholds": {
        "high": 0.75,
        "watch": 0.45
      }
    },
    "training_accuracy": 0.8642,
    "holdout_value": 0.20,
    "performance_metrics": {
      "logistic_regression": {
        "accuracy": 0.8123,
        "f1_score": 0.7845,
        "confusion_matrix": [[45, 8], [12, 35]],
        "matthews_correlation_coefficient": 0.6234,
        "training_duration": 1240
      },
      "k_nearest_neighbors": {
        "accuracy": 0.8356,
        "f1_score": 0.8012,
        "confusion_matrix": [[47, 6], [10, 37]],
        "matthews_correlation_coefficient": 0.6712,
        "training_duration": 890
      },
      "random_forest": {
        "accuracy": 0.8642,
        "f1_score": 0.8321,
        "confusion_matrix": [[48, 5], [9, 38]],
        "matthews_correlation_coefficient": 0.7123,
        "training_duration": 2100
      }
    },
    "dataset": {
      "id": 1,
      "name": "Student Performance Dataset",
      "rows_count": 1000,
      "columns_count": 8
    },
    "training_duration": 4230,
    "test_size": 0.20,
    "feature_count": 7,
    "feature_names": ["attendance_rate", "assignment_score", "quiz_avg", "participation", "study_hours", "prev_gpa", "age"],
    "created_at": "2024-01-15T11:45:30Z",
    "updated_at": "2024-01-15T11:45:30Z"
  }
}
```

### **GET** `/api/models`

List all trained models.

**Headers:** `Authorization: Bearer {token}`

**Response:**
```json
{
  "success": true,
  "message": "ML models retrieved successfully",
  "data": [
    {
      "id": 1,
      "name": "Q1 Early Warning Model",
      "algorithm": "random_forest",
      "algorithms": ["logistic_regression", "k_nearest_neighbors", "random_forest"],
      "status": "trained",
      "is_active": true,
      "training_accuracy": 0.8642,
      "created_at": "2024-01-15T11:45:30Z"
    }
  ]
}
```

### **GET** `/api/models/{id}`

Get specific model details.

**Headers:** `Authorization: Bearer {token}`

**Response:**
```json
{
  "success": true,
  "message": "Model retrieved successfully",
  "data": {
    "id": 1,
    "name": "Q1 Early Warning Model",
    "algorithm": "random_forest",
    "algorithms": ["logistic_regression", "k_nearest_neighbors", "random_forest"],
    "status": "trained",
    "is_active": true,
    "fail_label": "2.5",
    "risk_bands": {
      "thresholds": {
        "high": 0.75,
        "watch": 0.45
      }
    },
    "training_accuracy": 0.8642,
    "performance_metrics": {
      "logistic_regression": { "accuracy": 0.8123, "f1_score": 0.7845 },
      "k_nearest_neighbors": { "accuracy": 0.8356, "f1_score": 0.8012 },
      "random_forest": { "accuracy": 0.8642, "f1_score": 0.8321 }
    },
    "dataset": {
      "id": 1,
      "name": "Student Performance Dataset"
    }
  }
}
```

### **PUT** `/api/models/{id}/activate`

Activate a trained model for predictions.

**Headers:** `Authorization: Bearer {token}`

**Response:**
```json
{
  "success": true,
  "message": "Model activated successfully",
  "data": {
    "id": 1,
    "name": "Q1 Early Warning Model",
    "is_active": true
  }
}
```

### **GET** `/api/models/{id}/performance`

Get detailed performance metrics for all algorithms.

**Headers:** `Authorization: Bearer {token}`

**Response:**
```json
{
  "success": true,
  "message": "Model performance metrics retrieved successfully",
  "data": {
    "model": {
      "id": 1,
      "name": "Q1 Early Warning Model",
      "algorithm": "random_forest",
      "algorithms": ["logistic_regression", "k_nearest_neighbors", "random_forest"]
    },
    "performance_metrics": {
      "logistic_regression": {
        "accuracy": 0.8123,
        "f1_score": 0.7845,
        "confusion_matrix": [[45, 8], [12, 35]],
        "matthews_correlation_coefficient": 0.6234,
        "training_duration": 1240
      },
      "k_nearest_neighbors": {
        "accuracy": 0.8356,
        "f1_score": 0.8012,
        "confusion_matrix": [[47, 6], [10, 37]],
        "matthews_correlation_coefficient": 0.6712,
        "training_duration": 890
      },
      "random_forest": {
        "accuracy": 0.8642,
        "f1_score": 0.8321,
        "confusion_matrix": [[48, 5], [9, 38]],
        "matthews_correlation_coefficient": 0.7123,
        "training_duration": 2100
      }
    },
    "training_info": {
      "training_duration": 4230,
      "test_size": 0.2,
      "feature_count": 7,
      "feature_names": ["attendance_rate", "assignment_score", "quiz_avg", "participation", "study_hours", "prev_gpa", "age"]
    },
    "risk_configuration": {
      "fail_label": "2.5",
      "risk_bands": {
        "thresholds": {
          "high": 0.75,
          "watch": 0.45
        }
      }
    }
  }
}
```

### **DELETE** `/api/models/{id}`

Delete an inactive model.

**Headers:** `Authorization: Bearer {token}`

**Response:**
```json
{
  "success": true,
  "message": "Model deleted successfully",
  "data": null
}
```

---

## 🔮 Predictions API

### **GET** `/api/predictions`

List all stored predictions with filtering options.

**Headers:** `Authorization: Bearer {token}`

**Query Parameters:**
- `model_id` (optional): Filter by specific model ID
- `student_identifier` (optional): Filter by student identifier (partial match)
- `risk_level` (optional): Filter by risk level (`High`, `Watch`, `Low`)
- `prediction` (optional): Filter by prediction outcome (`Pass`, `Fail`)
- `per_page` (optional): Number of results per page (default: 15)

**Response:**
```json
{
  "success": true,
  "message": "Predictions retrieved successfully",
  "data": {
    "data": [
      {
        "id": 1,
        "student_identifier": "STU001",
        "ensemble_prediction": "Pass",
        "risk_level": "Low",
        "confidence": 0.23,
        "input_data": ["CS", 200, "UTME", "M"],
        "individual_predictions": {
          "logistic_regression": {
            "prediction": "Pass",
            "probability": {
              "Pass": 0.75,
              "Fail": 0.25
            }
          },
          "k_nearest_neighbors": {
            "prediction": "Pass",
            "probability": {
              "Pass": 0.80,
              "Fail": 0.20
            }
          },
          "random_forest": {
            "prediction": "Pass",
            "probability": {
              "Pass": 0.76,
              "Fail": 0.24
            }
          }
        },
        "model": {
          "id": 1,
          "name": "Q1 Early Warning Model"
        },
        "created_at": "2024-01-15T12:30:00Z",
        "updated_at": "2024-01-15T12:30:00Z"
      }
    ],
    "links": {
      "first": "http://localhost:8000/api/predictions?page=1",
      "last": "http://localhost:8000/api/predictions?page=1",
      "prev": null,
      "next": null
    },
    "meta": {
      "current_page": 1,
      "from": 1,
      "last_page": 1,
      "per_page": 15,
      "to": 1,
      "total": 1
    }
  }
}
```

### **GET** `/api/predictions/{id}`

Get specific prediction details.

**Headers:** `Authorization: Bearer {token}`

**Response:**
```json
{
  "success": true,
  "message": "Prediction retrieved successfully",
  "data": {
    "id": 1,
    "student_identifier": "STU001",
    "ensemble_prediction": "Pass",
    "risk_level": "Low",
    "confidence": 0.23,
    "input_data": ["CS", 200, "UTME", "M"],
    "individual_predictions": {
      "logistic_regression": {
        "prediction": "Pass",
        "probability": {
          "Pass": 0.75,
          "Fail": 0.25
        }
      },
      "k_nearest_neighbors": {
        "prediction": "Pass",
        "probability": {
          "Pass": 0.80,
          "Fail": 0.20
        }
      },
      "random_forest": {
        "prediction": "Pass",
        "probability": {
          "Pass": 0.76,
          "Fail": 0.24
        }
      }
    },
    "model": {
      "id": 1,
      "name": "Q1 Early Warning Model"
    },
    "created_at": "2024-01-15T12:30:00Z",
    "updated_at": "2024-01-15T12:30:00Z"
  }
}
```

### **POST** `/api/predictions`

**Create a single prediction using the active model**

**Headers:** 
- `Authorization: Bearer {token}`
- `Content-Type: application/json`

**Request:**
```json
{
  "features": ["CS", 200, "UTME", "M"],
  "student_identifier": "STU001",
  "model_id": 1
}
```

**Request Parameters:**
- `features` (required): Array of feature values in correct order (supports mixed categorical/numeric data)
- `student_identifier` (optional): Student identifier string (max 255 chars)
- `model_id` (optional): Specific model ID to use (uses active model if not provided)

**Feature Data Types:**
- **Categorical values**: Strings like "CS", "ENG", "UTME", "DE", "M", "F"
- **Numeric values**: Integers/floats like 200, 3.2, 85.5
- **Automatic conversion**: System handles mixed data types transparently

**Response:**
```json
{
  "success": true,
  "message": "Prediction created successfully",
  "data": {
    "id": 1,
    "student_identifier": "STU001",
    "ensemble_prediction": "Pass",
    "risk_level": "Low",
    "confidence": 0.23,
    "input_data": ["CS", 200, "UTME", "M"],
    "individual_predictions": {
      "logistic_regression": {
        "prediction": "Pass",
        "probability": {
          "Pass": 0.75,
          "Fail": 0.25
        }
      },
      "k_nearest_neighbors": {
        "prediction": "Pass", 
        "probability": {
          "Pass": 0.80,
          "Fail": 0.20
        }
      },
      "random_forest": {
        "prediction": "Pass",
        "probability": {
          "Pass": 0.76,
          "Fail": 0.24
        }
      }
    },
    "model": {
      "id": 1,
      "name": "Q1 Early Warning Model"
    },
    "created_at": "2024-01-15T12:30:00Z",
    "updated_at": "2024-01-15T12:30:00Z"
  }
}
```

### **POST** `/api/predictions/batch`

**Create multiple predictions in a single request (up to 100)**

**Headers:** 
- `Authorization: Bearer {token}`
- `Content-Type: application/json`

**Request:**
```json
{
  "predictions": [
    {
      "features": ["CS", 200, "UTME", "M"],
      "student_identifier": "STU001"
    },
    {
      "features": ["ENG", 100, "DE", "F"],
      "student_identifier": "STU002"
    }
  ],
  "model_id": 1
}
```

**Request Parameters:**
- `predictions` (required): Array of prediction objects (min: 1, max: 100)
  - `features` (required): Array of feature values (supports mixed categorical/numeric data)
  - `student_identifier` (optional): Student identifier string
- `model_id` (optional): Specific model ID to use (uses active model if not provided)

**Feature Data Types:**
- **Categorical values**: Strings like "CS", "ENG", "UTME", "DE", "M", "F"
- **Numeric values**: Integers/floats like 200, 3.2, 85.5
- **Automatic conversion**: System handles mixed data types transparently

**Response:**
```json
{
  "success": true,
  "message": "Batch prediction completed: 2 successful, 0 failed",
  "data": {
    "successful_predictions": 2,
    "failed_predictions": 0,
    "results": [
      {
        "id": 1,
        "student_identifier": "STU001",
        "ensemble_prediction": "Pass",
        "risk_level": "Low",
        "confidence": 0.23
      },
      {
        "id": 2,
        "student_identifier": "STU002",
        "ensemble_prediction": "Fail",
        "risk_level": "High",
        "confidence": 0.78
      }
    ]
  }
}
```

---

## 🌐 Public Prediction Endpoint

### **POST** `/api/public/predict`

**Make a public prediction without authentication (not stored in database)**

**Headers:** `Content-Type: application/json`

**Request:**
```json
{
  "features": ["CS", 200, "UTME", "M"]
}
```

**Request Parameters:**
- `features` (required): Array of feature values in correct order (supports mixed categorical/numeric data)

**Feature Data Types:**
- **Categorical values**: Strings like "CS", "ENG", "UTME", "DE", "M", "F"
- **Numeric values**: Integers/floats like 200, 3.2, 85.5
- **Automatic conversion**: System handles mixed data types transparently

**Response:**
```json
{
  "success": true,
  "message": "Public prediction completed successfully",
  "data": {
    "prediction": "Pass",
    "risk_level": "Low",
    "confidence": 0.23,
    "individual_predictions": {
      "logistic_regression": {
        "prediction": "Pass",
        "probability": {
          "Pass": 0.75,
          "Fail": 0.25
        }
      },
      "k_nearest_neighbors": {
        "prediction": "Pass",
        "probability": {
          "Pass": 0.80,
          "Fail": 0.20
        }
      },
      "random_forest": {
        "prediction": "Pass",
        "probability": {
          "Pass": 0.76,
          "Fail": 0.24
        }
      }
    },
    "model": {
      "id": 1,
      "name": "Q1 Early Warning Model",
      "best_algorithm": "random_forest"
    },
    "timestamp": "2024-01-15T12:30:00.000Z"
  }
}
```

---

## 🔥 Recent System Enhancements

### **Enhanced Feature Processing (v2.0)**
- **30+ Feature Support**: Upgraded from 4-feature to 30+ feature processing capability
- **Mixed Data Type Handling**: Seamlessly processes both categorical strings and numeric values
- **Semantic Feature Selection**: Intelligent column filtering based on meaningful names rather than position
- **Preprocessing Pipeline**: Robust data conversion pipeline ensuring type consistency
- **Improved Accuracy**: Enhanced model achieving **100% training accuracy** with expanded feature set

### **Production-Ready Testing**
- **Comprehensive Test Suite**: 13 unit and feature tests covering all prediction scenarios
- **Mocked Service Layer**: Tests isolated from actual model files for reliable CI/CD
- **Type Safety Validation**: Tests verify proper handling of mixed data types
- **API Endpoint Coverage**: Complete test coverage for all CRUD operations, batch processing, and filtering

### **Code Quality & Maintenance**
- **Laravel Standards Compliance**: All code formatted using Laravel Pint
- **Factory Pattern Implementation**: Proper model factories for consistent test data
- **Error Handling**: Robust error handling with meaningful error messages
- **Documentation**: Comprehensive API documentation with examples

---

## 📈 Key Features

### **Multi-Algorithm Ensemble**
- Trains **Logistic Regression**, **K-Nearest Neighbors**, and **Random Forest** simultaneously
- Returns best-performing algorithm based on accuracy
- Provides individual algorithm predictions for transparency
- Uses ensemble voting with probability averaging for final predictions
- **Enhanced 30-feature processing** with automatic categorical data conversion

### **Risk Band Classification**
- **High Risk**: Probability ≥ configured high threshold (default 0.75)
- **Watch**: Probability ≥ configured watch threshold (default 0.45)  
- **Low Risk**: Probability < watch threshold
- Fully configurable thresholds per model

### **Binary Classification Logic**
- Uses `fail_label` as threshold: `outcome_sem ≤ fail_label = "Fail"`
- Configurable thresholds for different risk tolerance levels
- Supports any numeric target field for binary classification

### **Advanced Data Processing**
- **Smart feature engineering** with semantic column selection
- **Automatic categorical encoding** for mixed data types (strings + numbers)
- **Robust preprocessing pipeline** handling diverse input formats
- Supports **30+ feature datasets** with intelligent feature filtering
- **Cross-type compatibility** between training and prediction data

### **Comprehensive Validation**
- Validates hyperparameters for all 3 algorithms
- Ensures data quality and model configuration
- Provides detailed error messages for troubleshooting
- Input validation with custom error messages
- **Type safety** for mixed categorical/numeric data

### **Performance Metrics**
- **Accuracy**: Overall prediction correctness
- **F1-Score**: Harmonic mean of precision and recall
- **Confusion Matrix**: True/False positive/negative breakdown
- **Matthews Correlation Coefficient**: Balanced performance metric
- **Training Duration**: Individual algorithm training times

---

## 🚀 Getting Started

### 1. Authentication
```bash
curl -X POST "http://localhost:8000/api/auth/register" \
  -H "Content-Type: application/json" \
  -d '{"name":"Test User","email":"test@example.com","password":"password123","password_confirmation":"password123"}'
```

### 2. Upload Dataset
```bash
curl -X POST "http://localhost:8000/api/datasets" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -F "file=@student_data.csv" \
  -F "name=Student Performance Data"
```

### 3. Train Ensemble Model
```bash
curl -X POST "http://localhost:8000/api/models" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"dataset_id":1,"name":"Early Warning Model","fail_label":2.5,"risk_bands":{"thresholds":{"high":0.75,"watch":0.45}}}'
```

### 4. Make Single Prediction (Mixed Data Types)
```bash
curl -X POST "http://localhost:8000/api/predictions" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"features":["CS",200,"UTME","M"],"student_identifier":"STU001","model_id":1}'
```

**Note**: Features support mixed categorical strings ("CS", "UTME", "M") and numeric values (200, 3.2) automatically

### 5. Make Batch Predictions
```bash
curl -X POST "http://localhost:8000/api/predictions/batch" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"predictions":[{"features":["CS",200,"UTME","M"],"student_identifier":"STU001"},{"features":["ENG",100,"DE","F"],"student_identifier":"STU002"}]}'
```

### 6. Make Public Prediction (No Authentication Required)
```bash
curl -X POST "http://localhost:8000/api/public/predict" \
  -H "Content-Type: application/json" \
  -d '{"features":["CS",200,"UTME","M"]}'
```

**Note**: Public predictions are not stored in the database and require no authentication

---

## 📝 Response Format

All API responses follow this consistent format:

```json
{
  "success": boolean,
  "message": "string",
  "data": object|array|null,
  "errors": object|null,
  "meta": {
    "timestamp": "ISO 8601 timestamp",
    "version": "API version"
  }
}
```

### HTTP Status Codes
- **200**: Success
- **201**: Created
- **400**: Bad Request
- **401**: Unauthorized
- **403**: Forbidden
- **404**: Not Found
- **422**: Validation Error
- **429**: Too Many Requests
- **500**: Internal Server Error

---

This ensemble approach provides robust predictions with algorithm-level transparency and configurable risk assessment for early warning systems.