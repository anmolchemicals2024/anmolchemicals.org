<div class="container">


<nav aria-label="Page navigation example pagnitaion">


  <ul class="pagination">


    <li class="page-item"><a class="page-link" href="speciality-chemicals.php">1</a></li>


    <li class="page-item"><a class="page-link" href="speciality-chemicals-two.php">2</a></li>


    <li class="page-item"><a class="page-link" href="speciality-chemicals-three.php">3</a></li>


    <li class="page-item"><a class="page-link" href="speciality-chemicals-four.php">4</a></li>


    <li class="page-item"><a class="page-link" href="speciality-chemicals-five.php">5</a></li>


    <li class="page-item"><a class="page-link" href="speciality-chemicals-six.php">6</a></li>


    <li class="page-item"><a class="page-link" href="speciality-chemicals-seven.php">7</a></li>


    <li class="page-item"><a class="page-link" href="speciality-chemicals-eight.php">8</a></li>


    <li class="page-item"><a class="page-link" href="speciality-chemicals-nine.php">9</a></li>


    <li class="page-item"><a class="page-link" href="speciality-chemicals-ten.php">10</a></li>


    <li class="page-item"><a class="page-link" href="speciality-chemicals-eleven.php">11</a></li>


    <li class="page-item"><a class="page-link" href="speciality-chemicals-twelve.php">12</a></li>


    <li class="page-item"><a class="page-link" href="speciality-chemicals-thirteen.php">13</a></li>


    <li class="page-item"><a class="page-link" href="speciality-chemicals-fourteen.php">14</a></li>


    <li class="page-item"><a class="page-link" href="speciality-chemicals-fifteen.php">15</a></li>


    <li class="page-item"><a class="page-link" href="speciality-chemicals-sixteen.php">16</a></li>


    <li class="page-item"><a class="page-link" href="speciality-chemicals-seventeen.php">17</a></li>


    <li class="page-item"><a class="page-link" href="speciality-chemicals-eighteen.php">18</a></li>


    <li class="page-item"><a class="page-link" href="speciality-chemicals-ninenteen.php">19</a></li>


    <li class="page-item"><a class="page-link" href="speciality-chemicals-twenty.php">20</a></li>


    


  </ul>


  <!-- <button id="show-more-button">......</button> -->


</nav>





<nav aria-label="Page navigation example pagnitaion">


  <ul class="pagination">


  <li class="page-item"><a class="page-link" href="speciality-chemicals-twentyone.php">21</a></li>


    <li class="page-item"><a class="page-link" href="speciality-chemicals-twentytwo.php">22</a></li>


    <li class="page-item"><a class="page-link" href="speciality-chemicals-twentythree.php">23</a></li>


    <li class="page-item"><a class="page-link" href="speciality-chemicals-twentyfour.php">24</a></li>


    <li class="page-item"><a class="page-link" href="speciality-chemicals-twentyfive.php">25</a></li>


    <li class="page-item"><a class="page-link" href="speciality-chemicals-twentysix.php">26</a></li>


    <li class="page-item"><a class="page-link" href="speciality-chemicals-twentyseven.php">27</a></li>


    <li class="page-item"><a class="page-link" href="speciality-chemicals-twentyeight.php">28</a></li>


    <li class="page-item"><a class="page-link" href="speciality-chemicals-twentyninet.php">29</a></li>


    <li class="page-item"><a class="page-link" href="speciality-chemicals-thirty.php">30</a></li>


    <li class="page-item"><a class="page-link" href="speciality-chemicals-thirty-one.php">31</a></li>


    <li class="page-item"><a class="page-link" href="speciality-chemicals-thirty-two.php">32</a></li>


    <li class="page-item"><a class="page-link" href="speciality-chemicals-thirty-three.php">33</a></li>


    <li class="page-item"><a class="page-link" href="speciality-chemicals-thirty-four.php">34</a></li>


    <li class="page-item"><a class="page-link" href="speciality-chemicals-thirty-five.php">35</a></li>


    <li class="page-item"><a class="page-link" href="speciality-chemicals-thirty-six.php">36</a></li>


    <li class="page-item"><a class="page-link" href="speciality-chemicals-thirty-seven.php">37</a></li>


    <li class="page-item"><a class="page-link" href="speciality-chemicals-thirty-eight.php">38</a></li>


    <li class="page-item"><a class="page-link" href="speciality-chemicals-thirty-nine.php">39</a></li>


    <li class="page-item"><a class="page-link" href="speciality-chemicals-fourty.php">40</a></li>


  </ul>





<!-- <button id="show-less-button" style="display: none;">Show Less</button> -->


</div>





<script>


  document.addEventListener("DOMContentLoaded", function () {


    const currentPageUrl = window.location.pathname;





    const paginationItems = document.querySelectorAll(".pagination li a");





    paginationItems.forEach((item) => {


        const pageUrl = item.getAttribute("href");





        if (currentPageUrl === pageUrl) {


            item.classList.add("active");


        }


    });


});


</script>