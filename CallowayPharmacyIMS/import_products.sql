-- Real Pharmaceutical Products for Calloway Pharmacy
-- Clear existing products
DELETE FROM products WHERE product_id > 0;

-- Insert comprehensive product catalog with realistic Philippine pharmacy prices
INSERT INTO products (name, category, price, stock_quantity, expiry_date, location) VALUES
-- Pain Relief
('Paracetamol 500mg', 'Pain Relief', 8.50, 150, '2026-06-30', 'Shelf A1'),
('Ibuprofen 200mg', 'Pain Relief', 12.00, 120, '2026-05-15', 'Shelf A1'),
('Aspirin 325mg', 'Pain Relief', 10.00, 200, '2026-08-20', 'Shelf A1'),
('Mefenamic Acid 250mg', 'Pain Relief', 15.00, 100, '2026-04-10', 'Shelf A2'),
('Naproxen 250mg', 'Pain Relief', 18.50, 80, '2026-07-05', 'Shelf A2'),

-- Cold & Flu
('Cough Syrup DXM', 'Cold & Flu', 85.00, 75, '2026-03-30', 'Shelf B1'),
('Cetirizine 10mg', 'Cold & Flu', 18.00, 110, '2026-09-12', 'Shelf B1'),
('Paracetamol Syrup', 'Cold & Flu', 75.00, 90, '2026-02-28', 'Shelf B2'),
('Decongestant Spray', 'Cold & Flu', 120.00, 60, '2026-05-20', 'Shelf B2'),
('Lozenges Throat', 'Cold & Flu', 45.00, 140, '2026-10-15', 'Shelf B3'),

-- Antibiotics
('Amoxicillin 250mg', 'Antibiotics', 25.00, 85, '2026-04-18', 'Shelf C1'),
('Amoxicillin 500mg', 'Antibiotics', 35.00, 70, '2026-04-18', 'Shelf C1'),
('Azithromycin 500mg', 'Antibiotics', 180.00, 50, '2026-06-22', 'Shelf C2'),
('Ciprofloxacin 500mg', 'Antibiotics', 150.00, 45, '2026-07-10', 'Shelf C2'),
('Doxycycline 100mg', 'Antibiotics', 95.00, 60, '2026-05-25', 'Shelf C3'),

-- Supplements
('Vitamin C 500mg', 'Supplements', 120.00, 200, '2026-12-31', 'Shelf D1'),
('Vitamin D3 1000IU', 'Supplements', 180.00, 150, '2026-11-20', 'Shelf D1'),
('Multivitamin Tablet', 'Supplements', 250.00, 130, '2026-10-30', 'Shelf D2'),
('Calcium Carbonate', 'Supplements', 350.00, 120, '2026-08-15', 'Shelf D2'),
('Iron Supplement 30mg', 'Supplements', 220.00, 100, '2026-09-05', 'Shelf D3'),
('Zinc Tablet 25mg', 'Supplements', 200.00, 110, '2026-09-30', 'Shelf D3'),

-- First Aid
('Antibiotic Cream', 'First Aid', 95.00, 95, '2026-06-10', 'Shelf E1'),
('Bandage Adhesive', 'First Aid', 25.00, 300, '2026-12-20', 'Shelf E1'),
('Gauze Sterile', 'First Aid', 35.00, 250, '2026-11-15', 'Shelf E2'),
('Alcohol 70%', 'First Aid', 45.00, 180, '2026-08-25', 'Shelf E2'),
('Antiseptic Liquid', 'First Aid', 75.00, 140, '2026-07-30', 'Shelf E3'),
('Elastic Bandage', 'First Aid', 60.00, 75, '2026-09-20', 'Shelf E3'),

-- Gastrointestinal
('Omeprazole 20mg', 'Gastrointestinal', 95.00, 70, '2026-05-15', 'Shelf F1'),
('Ranitidine 150mg', 'Gastrointestinal', 80.00, 85, '2026-06-10', 'Shelf F1'),
('Loperamide 2mg', 'Gastrointestinal', 22.00, 95, '2026-04-20', 'Shelf F2'),
('Antacid Tablet', 'Gastrointestinal', 35.00, 200, '2026-09-30', 'Shelf F2'),
('Probiotic Capsule', 'Gastrointestinal', 280.00, 60, '2026-08-15', 'Shelf F3'),

-- Dermatological
('Hydrocortisone Cream', 'Dermatological', 145.00, 50, '2026-05-20', 'Shelf G1'),
('Clotrimazole Cream', 'Dermatological', 120.00, 65, '2026-06-15', 'Shelf G1'),
('Salicylic Acid Wash', 'Dermatological', 185.00, 80, '2026-07-25', 'Shelf G2'),
('Moisturizing Lotion', 'Dermatological', 250.00, 120, '2026-10-30', 'Shelf G2'),

-- Cardiovascular
('Aspirin 81mg', 'Cardiovascular', 10.00, 180, '2026-08-20', 'Shelf H1'),
('Atorvastatin 10mg', 'Cardiovascular', 250.00, 40, '2026-03-15', 'Shelf H1'),
('Lisinopril 10mg', 'Cardiovascular', 220.00, 45, '2026-04-10', 'Shelf H2'),
('Metoprolol 50mg', 'Cardiovascular', 195.00, 50, '2026-05-05', 'Shelf H2'),

-- Respiratory
('Salbutamol Inhaler', 'Respiratory', 180.00, 35, '2026-06-30', 'Shelf I1'),
('Fluticasone Inhaler', 'Respiratory', 450.00, 30, '2026-07-20', 'Shelf I1'),
('Ipratropium Inhaler', 'Respiratory', 380.00, 32, '2026-08-10', 'Shelf I2'),

-- Vitamins & Minerals
('B-Complex Tablet', 'Vitamins & Minerals', 180.00, 150, '2026-10-15', 'Shelf J1'),
('Magnesium 250mg', 'Vitamins & Minerals', 320.00, 130, '2026-09-20', 'Shelf J1'),
('Potassium Supplement', 'Vitamins & Minerals', 280.00, 100, '2026-08-30', 'Shelf J2'),

-- Allergy Relief
('Loratadine 10mg', 'Allergy Relief', 65.00, 100, '2026-06-25', 'Shelf K1'),
('Fexofenadine 120mg', 'Allergy Relief', 85.00, 85, '2026-07-15', 'Shelf K1'),
('Diphenhydramine 25mg', 'Allergy Relief', 55.00, 110, '2026-08-20', 'Shelf K2'),

-- Sleep Aids
('Melatonin 5mg', 'Sleep Aids', 350.00, 75, '2026-10-10', 'Shelf L1'),
('Valerian Root', 'Sleep Aids', 420.00, 60, '2026-09-05', 'Shelf L1'),

-- Digestive
('Enzyme Tablet', 'Digestive', 280.00, 55, '2026-05-30', 'Shelf M1'),
('Fiber Supplement', 'Digestive', 320.00, 70, '2026-06-20', 'Shelf M1'),

-- Pain & Inflammation
('Diclofenac 50mg', 'Pain & Inflammation', 95.00, 95, '2026-04-25', 'Shelf N1'),
('Indomethacin 25mg', 'Pain & Inflammation', 110.00, 80, '2026-05-15', 'Shelf N1'),

-- Miscellaneous
('Glucose Tablets', 'Miscellaneous', 85.00, 200, '2026-12-31', 'Shelf O1'),
('Charcoal Tablets', 'Miscellaneous', 120.00, 120, '2026-08-10', 'Shelf O1'),
('Thermometer Digital', 'Miscellaneous', 350.00, 40, '2026-12-31', 'Shelf O2'),
('Blood Pressure Monitor', 'Miscellaneous', 1800.00, 15, '2026-12-31', 'Shelf O2'),
('Pulse Oximeter', 'Miscellaneous', 1200.00, 20, '2026-12-31', 'Shelf O3');
