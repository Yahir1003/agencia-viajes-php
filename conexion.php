<?php



    
    $conex = mysqli_connect(hostname: "localhost", port:3306, username: "root", password: "", database: "agencia");
  // Check connection
if (!$conex) {
    die("Connection failed: " . mysqli_connect_error());
  }
 // echo "Connected successfully";

?>