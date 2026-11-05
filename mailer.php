<?php 

function sendmail($to_email, $subject= "", $mailer_content= "")

{

    // Load PHPMailer library

    require_once("PHPMailer/PHPMailerAutoload.php");

    $mail = new PHPMailer; 

    

    //SMTP configuration  

    $mail->isSMTP(); 



    $mail->Host ='mail.anmolchemicals.org';

    $mail->SMTPAuth =true;

    $mail->Username ='noreply@anmolchemicals.org';

    $mail->Password ='Master@@123@@'; 

    $mail->SMTPSecure ='ssl';

    $mail->Port = 465;  

    

    // $mail->Host = 'smtp.gmail.com';

    // $mail->SMTPAuth = true;

    // $mail->Username = '';

    // $mail->Password = ''; 

    // $mail->SMTPSecure = 'tls';

    // $mail->Port = 587;  

    

    // $mail->Host = '	smtpout.secureserver.net'; //sender id host name

    // $mail->SMTPAuth = true;

    // $mail->Username = 'noreply@anmolchemicals.org';  //sender id 

    // $mail->Password = 'Master@@123@@';    //sender password

    // $mail->SMTPSecure = 'ssl';

    // $mail->Port = 465;  



     

    $mail->setFrom("noreply@anmolchemicals.org", "Website Enquiry"); //sender email address

    $mail->addReplyTo("noreply@anmolchemicals.org", "Website Enquiry");



    //$mail->addBCC('web@mubychem.com');          //add bcc for testing

     

    $mail->addAddress($to_email); 



    // Email subject

    $mail->Subject = $subject;

    

    // Set email format to HTML

    $mail->isHTML(true);

      

    // Email body content

    // $mailContent = "<h1>Send HTML Email using SMTP in CodeIgniter</h1>

    //     <p>This is a test email sending using SMTP mail server with PHPMailer.</p>";

    $mail->Body = $mailer_content;

    

    // Send email

    if(!$mail->send()){

        echo 'Message could not be sent.';

        echo 'Mailer Error: ' . $mail->ErrorInfo;

        return false;

    }else{

        return true;

    }

}







$name = $_POST['name'];

//$cname = $_POST['cname'];

$email = $_POST['email'];

$mobile = $_POST['mobile'];

 $industry = $_POST['myselect'];

// $thickness = $_POST['thickness'];

$enquiry = $_POST['Message'];



// echo "You entered: " . $name;

// echo "You entered: " . $email;

// echo "You entered: " . $mobile;

// echo "You entered: " . $industry;

// echo "You entered: " . $enquiry;





$html_content = " ";

$html_content .= "<p><b>Name: </b> ". $name ."</p>";

//$html_content .= "<p><b>Company Name: </b> ". $cname ."</p>";

$html_content .= "<p><b>Email: </b> ". $email ."</p>";

$html_content .= "<p><b>Mobile: </b> ". $mobile ."</p>";

$html_content .= "<p><b>Industry: </b> ".$industry ."</p>";

// $html_content .= "<p><b>Thickness: </b> ". $thickness ."</p>";

$html_content .= "<p><b>Enquiry: </b> ".  $enquiry ."</p>";



//$html_content .= "<p>Sent on: ". date()." </p>";





$email ="info@anmolchemicals.org";



$subject = "anmol chemicals Website Enquiry"; 



?>









<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Thank You</title>

     <link href="//maxcdn.bootstrapcdn.com/bootstrap/4.1.1/css/bootstrap.min.css" rel="stylesheet" id="bootstrap-css">

  <!--   <script src="//maxcdn.bootstrapcdn.com/bootstrap/4.1.1/js/bootstrap.min.js"></script>

    <script src="//cdnjs.cloudflare.com/ajax/libs/jquery/3.2.1/jquery.min.js"></script> -->

<style>

    /*@import url('https://fonts.googleapis.com/css?family=Raleway: 400,500,600,700,800,900&display=swap');*/

html,body {

    font-family: 'Raleway', sans-serif;  

}

.thankyou-page ._header {

    background: #7d7d7d;

    padding: 100px 30px;

    text-align: center; 

}

.thankyou-page ._header .logo {

    max-width: 200px;

    margin: 0 auto 50px;

}

.thankyou-page ._header .logo img {

    width: 100%;

}

.thankyou-page ._header h1 {

    font-size: 48px;

    font-weight: 800;

    color: white;

    margin: 0;

}

.thankyou-page ._body {

    margin: -70px 0 30px;

}

.thankyou-page ._body ._box {

    margin: auto;

    max-width: 80%;

    text-align: center;

    padding: 50px;

    background: white;

    border-radius: 3px;

    box-shadow: 0 0 35px rgba(10, 10, 10,0.12);

    -moz-box-shadow: 0 0 35px rgba(10, 10, 10,0.12);

    -webkit-box-shadow: 0 0 35px rgba(10, 10, 10,0.12);

}

.thankyou-page ._body ._box h2 {

    font-size: 27px;

    font-weight: 600;

 color: #6a6a6a;

}

.thankyou-page ._footer {

    text-align: center;

    padding: 35px 30px;

}



.thankyou-page ._footer .btn {

  /*   background: #4ab74a; */

    color: white;

    border: 0;

    font-size: 14px;

    font-weight: 600;

    border-radius: 0;

    letter-spacing: 0.8px;

    padding: 14px 20px;

    text-transform: uppercase;

        background: #e10000;

}

</style>

</head>

<body>

    

   



<div class="thankyou-page">

    <div class="_header">

       

         <h1>Thank You!</h1>

    </div>

    <div class="_body">

        <div class="_box">

            <?php

                $response = sendmail($email, $subject, $html_content);

                // echo $response;

                if ($response == true) {

                    echo " <h2> <strong>Your message has been sent.</strong> <br> We will contact you as soon as possible. </h2> "; 

                 }else{

                    echo "<h2> <strong>Something Went Wrong.</strong> Prease Try Again. </h2>";

                }

            ?>

            <!-- <script>

                let tID = setTimeout(function () {

                    window.location.href = "index.php";

                    window.clearTimeout(tID);       

                }, 5000);

            </script>    -->

        </div>

    </div>

    <div class="_footer">

        <p> Having trouble? <a href="index.php">Contact us</a> </p>

        <a class="btn" href="index.php">Back to homepage</a>

    </div>

</div>



<script>

    // Using ES6 feature.

    let redirect_Page = () => {

        let tID = setTimeout(function () {

            window.location.href = "https://www.encodedna.com/javascript/operators/default.htm";

            window.clearTimeout(tID);       // clear time out.

        }, 5000);

    }



    // Using regular methods.

    /* function redirect_Page () {

        var tID = setTimeout(function () {

            window.location.href = "https://www.encodedna.com/javascript/operators/default.htm";

            window.clearTimeout(tID);       // clear time out.

        }, 5000);

    } */

</script>



</body>

</html>





