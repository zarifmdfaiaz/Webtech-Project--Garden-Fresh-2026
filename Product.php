<?php
class Product
{
    function addProduct($connection, $fruit_name, $category, $quantity, $price, $description, $seller_name, $phone, $seller_email, $location, $image_path)
    {
        $sql = "INSERT INTO products (fruit_name, category, quantity, price, description, seller_name, phone, seller_email, location, image_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $statement = $connection->prepare($sql);
        $statement->bind_param("ssidssssss", $fruit_name, $category, $quantity, $price, $description, $seller_name, $phone, $seller_email, $location, $image_path);
        $result = $statement->execute();
        $statement->close();
        return $result;
    }

    function getProducts($connection)
    {
        $sql = "SELECT * FROM products ORDER BY product_id DESC";
        return $connection->query($sql);
    }
}
?>
