<footer class="mt-5" style="background: linear-gradient(135deg, var(--p-red), var(--d-red)); border-top: 5px solid var(--s-yellow); padding: 30px 0; color: white;">
    <div class="container text-center">
        <p class="mb-1 fw-bold">&copy; <?= date('Y') ?> PROJECT RECALL</p>
        <p class="small opacity-75">คลังข้อมูลโครงงานและนวัตกรรม สถาบันการอาชีวศึกษา</p>
    </div>
</footer>

<div id="backToTop" class="shadow" style="position:fixed; bottom:30px; right:30px; width:50px; height:50px; background:var(--s-yellow); color:#000; border-radius:50%; display:none; align-items:center; justify-content:center; cursor:pointer; z-index:2000; transition:0.3s;">
    <i class="bi bi-arrow-up-short fs-2"></i>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const btt = document.getElementById('backToTop');
    window.onscroll = () => {
        if (window.scrollY > 300) { btt.style.display = 'flex'; setTimeout(()=>btt.style.opacity='1',10); }
        else { btt.style.opacity = '0'; setTimeout(()=>btt.style.display='none',300); }
    };
    btt.onclick = () => window.scrollTo({top:0, behavior:'smooth'});
</script>
</body>
</html>