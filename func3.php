<?php
session_start();
include('include/security.php');
$con=mysqli_connect("localhost","root","","myhmsdb");
if(isset($_POST['adsub'])){
	verify_csrf_or_die();
	$username=clean_text($_POST['username1'] ?? '', 80);
	$password=clean_text($_POST['password2'] ?? '', 120);
	$stmt=mysqli_prepare($con,"select username from admintb where username=? and password=? limit 1");
	mysqli_stmt_bind_param($stmt,'ss',$username,$password);
	mysqli_stmt_execute($stmt);
	$result=mysqli_stmt_get_result($stmt);
	if($result && mysqli_num_rows($result)==1)
	{
		$_SESSION['username']=$username;
    $_SESSION['username1']=$username;
    $_SESSION['admin_role']='owner';
		header("Location:admin-panel1.php");
	}
	else
		// header("Location:error2.php");
		echo("<script>alert('Invalid Username or Password. Try Again!');
          window.location.href = 'index.php';</script>");
}
if(isset($_POST['update_data']))
{
	verify_csrf_or_die();
	$contact=clean_text($_POST['contact'] ?? '', 20);
	$status=clean_text($_POST['status'] ?? '', 20);
	$stmt=mysqli_prepare($con,"update appointmenttb set payment=? where contact=?");
	mysqli_stmt_bind_param($stmt,'ss',$status,$contact);
	$result=mysqli_stmt_execute($stmt);
	if($result)
		header("Location:updated.php");
}




function display_docs()
{
	global $con;
	$query="select * from doctb";
	$result=mysqli_query($con,$query);
	while($row=mysqli_fetch_array($result))
	{
		$username=$row['username'];
		echo '<option value="'.$username.'">'.$username.'</option>';
	}
}

if(isset($_POST['doc_sub']))
{
	verify_csrf_or_die();
	$name=clean_text($_POST['name'] ?? '', 80);
  $blank='';
  $spec='General';
  $fee=0;
	$stmt=mysqli_prepare($con,"insert into doctb(username,password,email,spec,docFees) values(?,?,?,?,?)");
  mysqli_stmt_bind_param($stmt,'ssssi',$name,$blank,$blank,$spec,$fee);
	$result=mysqli_stmt_execute($stmt);
	if($result)
		header("Location:adddoc.php");
}
