<?php include 'header.php'; ?>
<style>
    .glass-contact-panel { 
        background: rgba(15, 35, 25, 0.65); 
        backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px);
        border: 1px solid rgba(255, 255, 255, 0.25); 
        border-radius: 2rem; 
        color: #ffffff; 
        padding: 4rem; 
        box-shadow: 0 25px 50px rgba(0,0,0,0.5); 
    }
    
    /* Làm nền Form trắng sáng hơn để không bị chìm */
    .glass-input {
        background: rgba(255, 255, 255, 0.15) !important; 
        border: 1px solid rgba(255, 255, 255, 0.4) !important; 
        color: #ffffff !important;
        font-size: 1.05rem;
        transition: all 0.3s;
    }
    .glass-input:focus {
        background: rgba(255, 255, 255, 0.25) !important;
        border-color: #ffffff !important;
        box-shadow: 0 0 15px rgba(255, 255, 255, 0.3) !important;
    }
    .glass-input::placeholder { color: rgba(255, 255, 255, 0.7); } /* Chữ trong form rõ nét */
</style>

<div class="container mt-5 mb-5 animate-fade-up">
    <div class="row justify-content-center">
        <div class="col-md-9 col-lg-8">
            <div class="glass-contact-panel">
                <h2 class="fw-bold text-white mb-3 text-center fs-1" style="text-shadow: 0 4px 15px rgba(0,0,0,0.8);">Liên Hệ Với Chúng Tôi</h2>
                <p class="text-center text-light mb-5 fs-5">Nông Sản Việt luôn sẵn sàng lắng nghe và hỗ trợ bạn.</p>
                
                <div class="row mb-5 text-center g-4">
                    <div class="col-sm-6">
                        <div class="bg-success rounded-circle d-inline-flex align-items-center justify-content-center mb-3 border border-white border-opacity-50" style="width: 60px; height: 60px;">
                            <i data-lucide="phone-call" class="text-white" style="width:30px; height:30px;"></i>
                        </div>
                        <br><span class="fw-bold fs-3 text-white">1900 1234</span>
                        <div class="text-light mt-1 fs-6">Hotline hỗ trợ 24/7</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="bg-success rounded-circle d-inline-flex align-items-center justify-content-center mb-3 border border-white border-opacity-50" style="width: 60px; height: 60px;">
                            <i data-lucide="mail" class="text-white" style="width:30px; height:30px;"></i>
                        </div>
                        <br><span class="fw-bold fs-4 text-white">hotro@nongsanviet.vn</span>
                        <div class="text-light mt-1 fs-6">Email giải đáp thắc mắc</div>
                    </div>
                </div>
                
                <form onsubmit="event.preventDefault(); alert('Đã gửi tin nhắn thành công!');">
                    <div class="mb-4"><input type="text" class="form-control glass-input py-3 px-4 rounded-pill" placeholder="Họ và tên của bạn" required></div>
                    <div class="mb-4"><input type="email" class="form-control glass-input py-3 px-4 rounded-pill" placeholder="Email liên hệ" required></div>
                    <div class="mb-5"><textarea class="form-control glass-input py-3 px-4 rounded-4" rows="5" placeholder="Nội dung cần hỗ trợ..." required></textarea></div>
                    <button type="submit" class="btn btn-success w-100 py-3 rounded-pill fw-bold fs-4 shadow-lg" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); border: 2px solid rgba(255,255,255,0.4);">Gửi Tin Nhắn Ngay</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php include 'footer.php'; ?>