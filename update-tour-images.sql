-- Update existing tours with sample image URLs
UPDATE tour_packages SET 
    image_url_1 = 'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800',
    image_url_2 = 'https://images.unsplash.com/photo-1559827260-dc66d52bef19?w=800',
    image_url_3 = 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=800'
WHERE title LIKE '%Cox%';

UPDATE tour_packages SET 
    image_url_1 = 'https://images.unsplash.com/photo-1518709268805-4e9042af9f23?w=800',
    image_url_2 = 'https://images.unsplash.com/photo-1441974231531-c6227db76b6e?w=800',
    image_url_3 = 'https://images.unsplash.com/photo-1502082553048-f009c37129b9?w=800'
WHERE title LIKE '%Sundarbans%';

UPDATE tour_packages SET 
    image_url_1 = 'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800',
    image_url_2 = 'https://images.unsplash.com/photo-1433086966358-54859d0ed716?w=800',
    image_url_3 = 'https://images.unsplash.com/photo-1472214103451-9374bd1c798e?w=800'
WHERE title LIKE '%Sylhet%';

UPDATE tour_packages SET 
    image_url_1 = 'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800',
    image_url_2 = 'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?w=800',
    image_url_3 = 'https://images.unsplash.com/photo-1454496522488-7a8e488e8606?w=800'
WHERE title LIKE '%Bandarban%';

UPDATE tour_packages SET 
    image_url_1 = 'https://images.unsplash.com/photo-1477959858617-67f85cf4f1df?w=800',
    image_url_2 = 'https://images.unsplash.com/photo-1480714378408-67cf0d13bc1b?w=800',
    image_url_3 = 'https://images.unsplash.com/photo-1449824913935-59a10b8d2000?w=800'
WHERE title LIKE '%Dhaka%';

UPDATE tour_packages SET 
    image_url_1 = 'https://images.unsplash.com/photo-1559827260-dc66d52bef19?w=800',
    image_url_2 = 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=800',
    image_url_3 = 'https://images.unsplash.com/photo-1473496169904-658ba7c44d8a?w=800'
WHERE title LIKE '%Saint Martin%';
