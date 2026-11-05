

<?php

function sendmail($emailT, $subject, $html_content, $number, $message, $file_tmp, $file_name, $department)

{

    require_once("PHPMailer/PHPMailerAutoload.php");

    $mail = new PHPMailer;



    // SMTP configuration

    $mail->isSMTP();

    $mail->Host = 'mail.anmolchemicals.org';

    $mail->SMTPAuth = true; 

    $mail->Username = 'noreply@anmolchemicals.org';

    $mail->Password = 'Master@@123@@';

    $mail->SMTPSecure = 'ssl';

    $mail->Port = 465;



    $mail->setFrom("noreply@anmolchemicals.org", "Website Enquiry");

    $mail->addReplyTo("noreply@anmolchemicals.org", "Website Enquiry");



    // Add attachment if provided

    if (!empty($file_tmp) && !empty($file_name)) {

        $mail->AddAttachment($file_tmp, $file_name);

    }



    $mail->addAddress($emailT);



    // Email subject

    $mail->Subject = $subject;



    // Set email format to HTML

    $mail->isHTML(true);



    // Email body content

    $mail->Body = $html_content;



    // Send email

    if (!$mail->send()) {

        echo 'Message could not be sent.';

        echo 'Mailer Error: ' . $mail->ErrorInfo;

        return false;

    } else {

        return true;

    }

}



if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = $_POST['name'];

    $email = $_POST['email'];

    $number = $_POST['number'];

    $department = $_POST['department'];

    $message = $_POST['message'];



    // Retrieve file information

    $file_tmp = $_FILES['resume']['tmp_name'];

    $file_name = $_FILES['resume']['name'];



    $html_content = "<p><b>Name: </b>" . $name . "</p>";

    $html_content .= "<p><b>Email: </b>" . $email . "</p>";

    $html_content .= "<p><b>Mobile: </b>" . $number . "</p>";

    $html_content .= "<p><b>Department: </b>" . $department . "</p>";

    $html_content .= "<p><b>Message: </b>" . $message . "</p>";



    $subject = "Job Application from Anmol chemicals Website";

     $email = "hr@anmolchemicals.org";

  

}

?>





<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Thank You</title>

     <link href="//maxcdn.bootstrapcdn.com/bootstrap/4.1.1/css/bootstrap.min.css" rel="stylesheet" id="bootstrap-css">



<style>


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

                   $response = sendmail($emailT, $subject, $html_content, $number, $message, $file_tmp, $file_name, $department);



                // echo $response;

                if ($response == true) {

                    echo " <h2> <strong>Your message has been sent.</strong> <br> We will contact you as soon as possible. </h2> <br>
                            <a href="index.php">Back to homepage</a> "; 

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

            window.location.href = "index.php";

            window.clearTimeout(tID);       // clear time out.

        }, 5000);

    }





</script>



</body>

</html>



