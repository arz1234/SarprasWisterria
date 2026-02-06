CREATE OR REPLACE VIEW v_equipment_damage_stats AS
SELECT 
    e.id,
    e.name,
    e.code,
    e.image,
    c.name as category_name,
    COUNT(ch.id) as damage_count,
    MAX(ch.recorded_at) as last_damaged_at
FROM equipment e
LEFT JOIN categories c ON e.category_id = c.id
LEFT JOIN condition_history ch ON e.id = ch.equipment_id AND ch.new_condition IN ('rusak_ringan', 'rusak_berat')
GROUP BY e.id, e.name, e.code, e.image, c.name;
