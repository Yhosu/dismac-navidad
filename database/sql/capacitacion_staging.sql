-- ============================================================================
-- DISMAC NAVIDAD - DATOS DE CAPACITACIÓN EN VIVO (STAGING)
-- ============================================================================
-- Script seguro y re-ejecutable:
--   1. Limpia únicamente los registros de capacitación anteriores (prefijo CAP-% y CI 9900%).
--   2. Inserta 7 participantes, ventas, ítems válidos y formularios de prueba
--      distribuidos en Santa Cruz, Cochabamba, El Alto, La Paz, Sucre y Tarija.
--   3. No borra usuarios, sucursales, premios ni ventas reales de staging.
-- ============================================================================

SET NAMES utf8mb4;
SET @now = NOW();
SET @today = CURDATE();
SET @cur_time = CURTIME();
SET @invoice_sample = 'https://www.w3.org/WAI/ER/tests/xhtml/testfiles/resources/pdf/dummy.pdf';

-- ----------------------------------------------------------------------------
-- 0. Limpieza previa de registros de capacitación (idempotente)
-- ----------------------------------------------------------------------------
DELETE FROM forms WHERE control_code LIKE 'CAP-%' OR ci_number LIKE '9900%';
DELETE FROM sale_items WHERE sale_id IN (SELECT id FROM sales WHERE control_code LIKE 'CAP-%');
DELETE FROM sales WHERE control_code LIKE 'CAP-%';
DELETE FROM participants WHERE ci_number LIKE '9900%';

-- ----------------------------------------------------------------------------
-- 1. Participantes de capacitación (7 clientes ficticios)
-- ----------------------------------------------------------------------------
SET @p1 = UUID(); -- Carlos Mendoza Rojas (SCZ - RET Roja T1)
SET @p2 = UUID(); -- Lucía Fernández Vaca (SCZ - RET Plateada T2)
SET @p3 = UUID(); -- Jorge Torrico Siles (CBA - RET Dorada T3)
SET @p4 = UUID(); -- María Mamani Quispe (El Alto - RET Plateada T2)
SET @p5 = UUID(); -- Andrés Paredes Lima (La Paz - RET Dorada T3)
SET @p6 = UUID(); -- Valeria Flores Cruz (Chuquisaca - ECO Globo Virtual)
SET @p7 = UUID(); -- Diego Aramayo Arce (Tarija - ECO Listo para Entregar)

INSERT INTO participants (id, name, cellphone, birth_date, ci_number, document_type, city, status, email, date, time, created_at, updated_at)
VALUES
(@p1, 'Carlos Mendoza Rojas',  '70011001', '1992-05-14', '99001001', 'CI', 'Santa Cruz', 'registered', 'carlos.mendoza.cap@example.com',  @today, @cur_time, @now, @now),
(@p2, 'Lucía Fernández Vaca',  '70011002', '1989-08-22', '99001002', 'CI', 'Santa Cruz', 'registered', 'lucia.fernandez.cap@example.com', @today, @cur_time, @now, @now),
(@p3, 'Jorge Torrico Siles',   '70011003', '1985-11-03', '99001003', 'CI', 'Cochabamba', 'registered', 'jorge.torrico.cap@example.com',   @today, @cur_time, @now, @now),
(@p4, 'María Mamani Quispe',   '70011004', '1994-02-18', '99001004', 'CI', 'El Alto',    'registered', 'maria.mamani.cap@example.com',    @today, @cur_time, @now, @now),
(@p5, 'Andrés Paredes Lima',   '70011005', '1990-07-09', '99001005', 'CI', 'La Paz',     'registered', 'andres.paredes.cap@example.com',  @today, @cur_time, @now, @now),
(@p6, 'Valeria Flores Cruz',   '70022001', '1993-12-01', '99002001', 'CI', 'Chuquisaca', 'registered', 'valeria.flores.cap@example.com',  @today, @cur_time, @now, @now),
(@p7, 'Diego Aramayo Arce',    '70022002', '1988-04-27', '99002002', 'CI', 'Tarija',     'registered', 'diego.aramayo.cap@example.com',   @today, @cur_time, @now, @now);

-- ----------------------------------------------------------------------------
-- 2. Ventas asociadas (sales)
-- ----------------------------------------------------------------------------
SET @s1 = UUID();
SET @s2 = UUID();
SET @s3 = UUID();
SET @s4 = UUID();
SET @s5 = UUID();
SET @s6 = UUID();
SET @s7 = UUID();

INSERT INTO sales (id, participant_id, city_agency, name, sale_date, control_code, business_unit, quantity_items, total_amount, invoice_url, invoice_number, sale_type, active, created_at, updated_at)
VALUES
(@s1, @p1, 'Santa Cruz', 'Carlos Mendoza Rojas',  DATE_FORMAT(@now, '%Y-%m-%d'), 'CAP-RET-SCZ-01', 'RET', 1,  450.00, @invoice_sample, 990101, 'CONTADO', 1, @now, @now),
(@s2, @p2, 'Santa Cruz', 'Lucía Fernández Vaca',  DATE_FORMAT(@now, '%Y-%m-%d'), 'CAP-RET-SCZ-02', 'RET', 1, 2200.00, @invoice_sample, 990102, 'CONTADO', 1, @now, @now),
(@s3, @p3, 'Cochabamba', 'Jorge Torrico Siles',   DATE_FORMAT(@now, '%Y-%m-%d'), 'CAP-RET-CBA-01', 'RET', 1, 6500.00, @invoice_sample, 990103, 'CONTADO', 1, @now, @now),
(@s4, @p4, 'El Alto',    'María Mamani Quispe',   DATE_FORMAT(@now, '%Y-%m-%d'), 'CAP-RET-ALT-01', 'RET', 1, 1850.00, @invoice_sample, 990104, 'CONTADO', 1, @now, @now),
(@s5, @p5, 'La Paz',     'Andrés Paredes Lima',   DATE_FORMAT(@now, '%Y-%m-%d'), 'CAP-RET-LPZ-01', 'RET', 1, 5800.00, @invoice_sample, 990105, 'CONTADO', 1, @now, @now),
(@s6, @p6, 'Chuquisaca', 'Valeria Flores Cruz',   DATE_FORMAT(@now, '%Y-%m-%d'), 'CAP-ECO-SUC-01', 'ECO', 1, 3200.00, @invoice_sample, 990201, 'CONTADO', 1, @now, @now),
(@s7, @p7, 'Tarija',     'Diego Aramayo Arce',    DATE_FORMAT(@now, '%Y-%m-%d'), 'CAP-ECO-TJA-01', 'ECO', 1, 7400.00, @invoice_sample, 990202, 'CONTADO', 1, @now, @now);

-- ----------------------------------------------------------------------------
-- 3. Ítems de venta válidos (code_brand = 2, monto >= 100)
-- ----------------------------------------------------------------------------
SET @si1 = UUID();
SET @si2 = UUID();
SET @si3 = UUID();
SET @si4 = UUID();
SET @si5 = UUID();
SET @si6 = UUID();
SET @si7 = UUID();

INSERT INTO sale_items (id, sale_id, name, code_brand, name_brand, amount, quantity, category, active, created_at, updated_at)
VALUES
(@si1, @s1, 'Licuadora Oster Clásica 600W',        2, 'DISMAC',  450.00, 1, 10, 1, @now, @now),
(@si2, @s2, 'Lavadora Samsung Digital 13Kg',       2, 'DISMAC', 2200.00, 1, 10, 1, @now, @now),
(@si3, @s3, 'Televisor LG QNED 65 Pulgadas 4K',    2, 'DISMAC', 6500.00, 1, 10, 1, @now, @now),
(@si4, @s4, 'Cocina Mabe 4 Hornallas Inox',        2, 'DISMAC', 1850.00, 1, 10, 1, @now, @now),
(@si5, @s5, 'Refrigerador Samsung Side by Side',   2, 'DISMAC', 5800.00, 1, 10, 1, @now, @now),
(@si6, @s6, 'Horno Microondas LG + Freidora Aire', 2, 'DISMAC', 3200.00, 1, 10, 1, @now, @now),
(@si7, @s7, 'Smart TV Samsung Neo QLED 75"',       2, 'DISMAC', 7400.00, 1, 10, 1, @now, @now);

-- ----------------------------------------------------------------------------
-- 4. Formularios de participación (forms)
--    Nota: Los IDs de sucursal y premios se resuelven dinámicamente por nombre.
-- ----------------------------------------------------------------------------
SET @branch_sucre = (SELECT id FROM branchs WHERE name = 'T. Sucre c/ Ravelo #136' LIMIT 1);
SET @branch_tarija = (SELECT id FROM branchs WHERE name = 'T. Tarija c/ Sucre esq. Avaroa' LIMIT 1);
SET @prize_200 = (SELECT id FROM prizes WHERE name = 'Premio 200 Bs' LIMIT 1);
SET @prize_500 = (SELECT id FROM prizes WHERE name = 'Premio 500 Bs' LIMIT 1);

INSERT INTO forms (
    id, code, name, ci_number, cellphone, invoice_url, control_code,
    business_unit, sphere_color, sphere_tier, city, status, type,
    sale_id, sale_item_id, participant_id, branch_id, pickup_branch_id, prize_id,
    is_scratched, observations, created_at, updated_at
)
VALUES
-- Casos POS (RET): listos para asignar premio desde /admin con usuario de la ciudad
(UUID(), 'CAP-POS-01', 'Carlos Mendoza Rojas', '99001001', '70011001', @invoice_sample, 'CAP-RET-SCZ-01', 'RET', 'Roja',     'T1', 'Santa Cruz', 'registered', 'dismac', @s1, @si1, @p1, NULL, NULL, NULL, 0, 'Capacitación: POS Santa Cruz - Esfera Roja (T1)', @now, @now),
(UUID(), 'CAP-POS-02', 'Lucía Fernández Vaca', '99001002', '70011002', @invoice_sample, 'CAP-RET-SCZ-02', 'RET', 'Plateada', 'T2', 'Santa Cruz', 'registered', 'dismac', @s2, @si2, @p2, NULL, NULL, NULL, 0, 'Capacitación: POS Santa Cruz - Esfera Plateada (T2)', @now, @now),
(UUID(), 'CAP-POS-03', 'Jorge Torrico Siles',  '99001003', '70011003', @invoice_sample, 'CAP-RET-CBA-01', 'RET', 'Dorada',   'T3', 'Cochabamba', 'registered', 'dismac', @s3, @si3, @p3, NULL, NULL, NULL, 0, 'Capacitación: POS Cochabamba - Esfera Dorada (T3)', @now, @now),
(UUID(), 'CAP-POS-04', 'María Mamani Quispe',  '99001004', '70011004', @invoice_sample, 'CAP-RET-ALT-01', 'RET', 'Plateada', 'T2', 'El Alto',    'registered', 'dismac', @s4, @si4, @p4, NULL, NULL, NULL, 0, 'Capacitación: POS El Alto - Esfera Plateada (T2)', @now, @now),
(UUID(), 'CAP-POS-05', 'Andrés Paredes Lima',  '99001005', '70011005', @invoice_sample, 'CAP-RET-LPZ-01', 'RET', 'Dorada',   'T3', 'La Paz',     'registered', 'dismac', @s5, @si5, @p5, NULL, NULL, NULL, 0, 'Capacitación: POS La Paz - Esfera Dorada (T3)', @now, @now),

-- Caso ECO 1: Globo virtual pendiente de reventar en Frontend (/participate/99002001) y elegir sucursal
(UUID(), 'CAP-ECO-01', 'Valeria Flores Cruz',  '99002001', '70022001', @invoice_sample, 'CAP-ECO-SUC-01', 'ECO', 'Plateada', 'T2', 'Chuquisaca', 'registered', 'dismac', @s6, @si6, @p6, NULL, NULL, @prize_200, 0, 'Capacitación: ECO Globo virtual pendiente de abrir en frontend', @now, @now),

-- Caso ECO 2: Ya reventó globo y eligió recojo en Tarija -> listo para entregar en /admin
(UUID(), 'CAP-ECO-02', 'Diego Aramayo Arce',   '99002002', '70022002', @invoice_sample, 'CAP-ECO-TJA-01', 'ECO', 'Dorada',   'T3', 'Tarija',     'used',       'dismac', @s7, @si7, @p7, NULL, @branch_tarija, @prize_500, 1, 'Capacitación: ECO con sucursal de recojo seleccionada (T. Tarija)', @now, @now);
