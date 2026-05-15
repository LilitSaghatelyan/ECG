CREATE DATABASE IF NOT EXISTS ecg_platform CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ecg_platform;

CREATE TABLE patients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(255) NOT NULL,
    age INT NULL,
    gender VARCHAR(20) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE analyses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    signal_type VARCHAR(30) NOT NULL DEFAULT 'ecg',
    file_name VARCHAR(255) NOT NULL,
    stored_file_name VARCHAR(255) NOT NULL,
    sampling_frequency INT NOT NULL,
    sample_count INT NOT NULL,
    duration_seconds DECIMAL(10,2) NULL,
    peak_count INT DEFAULT 0,
    mean_hr DECIMAL(10,2) NULL,
    sdnn DECIMAL(10,2) NULL,
    rmssd DECIMAL(10,2) NULL,
    dominant_frequency DECIMAL(10,4) NULL,
    signal_mean DECIMAL(14,6) NULL,
    signal_std DECIMAL(14,6) NULL,
    peak_amplitude DECIMAL(14,6) NULL,
    rms_value DECIMAL(14,6) NULL,
    zero_crossing_rate DECIMAL(14,6) NULL,
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_analyses_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE
);

CREATE TABLE ecg_samples (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    analysis_id INT NOT NULL,
    sample_index INT NOT NULL,
    time_value DECIMAL(12,6) NULL,
    raw_value DECIMAL(14,6) NOT NULL,
    filtered_value DECIMAL(14,6) NULL,
    CONSTRAINT fk_ecg_samples_analysis FOREIGN KEY (analysis_id) REFERENCES analyses(id) ON DELETE CASCADE
);

CREATE TABLE ecg_peaks (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    analysis_id INT NOT NULL,
    peak_index INT NOT NULL,
    peak_time DECIMAL(12,6) NOT NULL,
    peak_value DECIMAL(14,6) NOT NULL,
    CONSTRAINT fk_ecg_peaks_analysis FOREIGN KEY (analysis_id) REFERENCES analyses(id) ON DELETE CASCADE
);

CREATE TABLE rr_intervals (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    analysis_id INT NOT NULL,
    rr_order_num INT NOT NULL,
    rr_seconds DECIMAL(12,6) NOT NULL,
    rr_milliseconds DECIMAL(12,3) NOT NULL,
    CONSTRAINT fk_rr_intervals_analysis FOREIGN KEY (analysis_id) REFERENCES analyses(id) ON DELETE CASCADE
);

CREATE TABLE fft_bins (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    analysis_id INT NOT NULL,
    bin_order_num INT NOT NULL,
    frequency DECIMAL(12,6) NOT NULL,
    magnitude DECIMAL(14,6) NOT NULL,
    CONSTRAINT fk_fft_bins_analysis FOREIGN KEY (analysis_id) REFERENCES analyses(id) ON DELETE CASCADE
);