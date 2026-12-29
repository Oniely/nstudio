-- Products recovered from the main branch's images. Safe to re-run on an existing database.
INSERT IGNORE INTO colour (id, colour_value, hex_code) VALUES
    (12, 'Beige Check', '#A39382');

INSERT IGNORE INTO product_tbl (product_id, product_name, product_description, product_price, product_category, product_type_id, product_new, keywords) VALUES
    (15, 'Checked Wool-Blend Overshirt', 'Introducing our Checked Wool-Blend Overshirt, a versatile wardrobe essential that effortlessly combines style and comfort. Crafted with meticulous attention to detail, this overshirt is designed to elevate your everyday look with its timeless appeal', 4999, 'MEN', 3, 1, 'overshirt,overshirts,checked,check,plaid,flannel,wool,shacket,men,beige,brown');

INSERT IGNORE INTO product_item (id, product_id, colour_id, size_id, quantity, product_image1, product_image2, product_image3) VALUES
    (109, 15, 12, 1, 12, '1_image1.png', '1_image2.png', '1_image3.png'),
    (110, 15, 12, 2, 6, '1_image1.png', '1_image2.png', '1_image3.png'),
    (111, 15, 12, 3, 15, '1_image1.png', '1_image2.png', '1_image3.png'),
    (112, 15, 12, 4, 0, '1_image1.png', '1_image2.png', '1_image3.png'),
    (113, 15, 12, 5, 4, '1_image1.png', '1_image2.png', '1_image3.png'),
    (114, 15, 12, 6, 20, '1_image1.png', '1_image2.png', '1_image3.png');

UPDATE product_item SET product_image1 = '44_image1.png', product_image2 = '44_image2.png', product_image3 = '44_image3.png' WHERE product_image1 = 'prod44.png';
UPDATE product_item SET product_image2 = '38_image2.png', product_image3 = '38_image3.png' WHERE product_image1 = '38_image1.png' AND product_image2 IS NULL;
UPDATE product_item SET product_image2 = '50_image2.png', product_image3 = '50_image3.png' WHERE product_image1 = '50_image1.png' AND product_image2 IS NULL;
UPDATE product_item SET product_image2 = '77_image2.png', product_image3 = '77_image3.png' WHERE product_image1 = '77_image1.png' AND product_image2 IS NULL;
