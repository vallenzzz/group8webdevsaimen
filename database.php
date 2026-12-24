<?php

	$db_server= "localhost";
	$db_user= "root";
	$db_pass= "";
	$db_name= "calmcampus";
	$conn= "";
	
	$conn= mysqli_connect($db_server, $db_user, $db_pass, $db_name);

	if($conn){
		echo"connect yay";
	}
	else if {
		echo"tak connect :(";
	}

	create table if not exists goals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    goal_title VARCHAR(50) NOT NULL,
    category VARCHAR(20) NOT NULL,
    target VARCHAR(20) NOT NULL,
	frequency VARCHAR(20) NOT NULL,
    start_date DATE NOT NULL,
    target_date DATE,
    why_matters VARCHAR(100)
	);

	create table if not exists todaycheckin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    what_u_did VARCHAR(50) NOT NULL,
    minutes INT(20) NOT NULL,
    mood INT(20),
	note VARCHAR(20) NOT NULL,
	);


?>