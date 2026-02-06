
-- Table: inspection_templates
CREATE TABLE IF NOT EXISTS inspection_templates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NULL,
    name VARCHAR(100) NOT NULL,
    checklist_items JSON NOT NULL, -- Array of strings e.g. ["Physical Check", "Screen", "Battery"]
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Table: pre_inspections
CREATE TABLE IF NOT EXISTS pre_inspections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    borrowing_id INT NOT NULL,
    equipment_id INT NOT NULL,
    inspector_id INT NOT NULL,
    inspection_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    condition_description TEXT,
    checklist_results JSON, -- Object e.g. {"Physical Check": "Good", "Screen": "Scratch"}
    photos JSON, -- Array of file paths
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (borrowing_id) REFERENCES borrowings(id) ON DELETE CASCADE,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE,
    FOREIGN KEY (inspector_id) REFERENCES users(id) ON DELETE CASCADE
);

-- OPTIONAL: Add trigger to auto-create 'Default' template for categories if missing? 
-- process handled in code.
