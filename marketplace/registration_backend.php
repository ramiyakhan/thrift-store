<?php
require_once('dbconnect.php');
if(isset($_POST['uname']) && isset($_POST['uemail']) && isset($_POST['uphone']) && isset($_POST['ucity']) && isset($_POST['ustreet']) && isset($_POST['uhouse']) && isset($_POST['upassword'])){
	$a=$_POST['uname'];
	$b=$_POST['uemail'];
	$c=$_POST['uphone'];
	$d=$_POST['ucity'];
	$e=$_POST['ustreet'];
	$f=$_POST['uhouse'];
	$g=$_POST['upassword'];
	$exists="SELECT * FROM user WHERE email='$b' OR phone='$c' OR password='$g'";
	$result=mysqli_query($con,$exists);
	if(mysqli_num_rows($result)>0){
		header("Location:registration.php");
	}
	else{
		$sql="INSERT INTO user VALUES (NULL, '$a', '$b', '$g', DEFAULT, '$c', '$d', '$e', '$f')";
		$insert=mysqli_query($con,$sql);
		if(mysqli_affected_rows($con)){
			header("Location:homepage.php");
		}
		else{
			header("Location:registration.php");
		}
	}



}