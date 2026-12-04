document.addEventListener("DOMContentLoaded", function () {
  lucide.createIcons();

  // 1. Scroll Reveal
  const revealElements = document.querySelectorAll(".reveal-up");
  const revealObserver = new IntersectionObserver(
    (entries, observer) => {
      entries.forEach((entry, index) => {
        if (entry.isIntersecting) {
          setTimeout(() => {
            entry.target.classList.add("active");
          }, index * 80);
          observer.unobserve(entry.target);
        }
      });
    },
    { threshold: 0.05, rootMargin: "0px 0px -50px 0px" }
  );
  revealElements.forEach((el) => revealObserver.observe(el));

  // 2. Hiệu ứng gõ chữ
  const slogans = [
    "Mua trực tiếp từ nhà vườn, cắt giảm trung gian.",
    "100% Sạch sẽ, an toàn, chuẩn VietGAP.",
    "Giao hàng nhanh chóng, bảo hành độ tươi ngon.",
  ];
  let sloganIndex = 0;
  let charIndex = 0;
  let isDeleting = false;
  const typewriterEl = document.getElementById("sloganTypewriter");

  function typeWriterEffect() {
    if (!typewriterEl) return;
    const currentText = slogans[sloganIndex];
    if (isDeleting) {
      typewriterEl.innerText = currentText.substring(0, charIndex - 1);
      charIndex--;
    } else {
      typewriterEl.innerText = currentText.substring(0, charIndex + 1);
      charIndex++;
    }
    let typeSpeed = isDeleting ? 30 : 60;
    if (!isDeleting && charIndex === currentText.length) {
      typeSpeed = 2500;
      isDeleting = true;
    } else if (isDeleting && charIndex === 0) {
      isDeleting = false;
      sloganIndex = (sloganIndex + 1) % slogans.length;
      typeSpeed = 500;
    }
    setTimeout(typeWriterEffect, typeSpeed);
  }
  typeWriterEffect();

  // 3. Đếm ngược Flash Sale
  const mainTimer = document.getElementById("mainFlashSaleTimer");
  if (mainTimer) {
    const endTime = Number(mainTimer.getAttribute("data-endtime"));
    if (Number.isFinite(endTime)) {
      const updateTimer = () => {
        const distance = endTime - Date.now();
        if (distance <= 0) {
          mainTimer.textContent = "ĐÃ KẾT THÚC";
          clearInterval(timerInterval);
          return;
        }

        const hours = Math.floor(distance / (1000 * 60 * 60));
        const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
        const seconds = Math.floor((distance % (1000 * 60)) / 1000);
        mainTimer.textContent =
          String(hours).padStart(2, "0") +
          ":" +
          String(minutes).padStart(2, "0") +
          ":" +
          String(seconds).padStart(2, "0");
      };
      const timerInterval = setInterval(updateTimer, 1000);
      updateTimer();
    }
  }

  // 4. Hiệu ứng thời tiết
  const canvas = document.getElementById("weatherCanvas");
  if (canvas) {
    const ctx = canvas.getContext("2d");
    let particles = [];
    let currentEffect = "none";
    let animationId;

    function resizeCanvas() {
      canvas.width = window.innerWidth;
      canvas.height = window.innerHeight;
    }
    window.addEventListener("resize", resizeCanvas);
    resizeCanvas();

    function createParticles() {
      particles = [];
      let count = 0;
      if (currentEffect === "snow") count = 100;
      if (currentEffect === "rain") count = 150;
      if (currentEffect === "fog") count = 30;
      if (currentEffect === "firefly") count = 60;

      for (let i = 0; i < count; i++) {
        particles.push({
          x: Math.random() * canvas.width,
          y: Math.random() * canvas.height,
          radius:
            currentEffect === "fog"
              ? Math.random() * 100 + 50
              : currentEffect === "firefly"
              ? Math.random() * 2 + 1
              : Math.random() * 2 + 1,
          speedY:
            currentEffect === "rain"
              ? Math.random() * 10 + 10
              : currentEffect === "firefly"
              ? Math.random() * -1 - 0.5
              : Math.random() * 1 + 0.5,
          speedX:
            currentEffect === "snow"
              ? Math.random() * 1 - 0.5
              : currentEffect === "firefly"
              ? Math.random() * 2 - 1
              : currentEffect === "fog"
              ? Math.random() * 0.5 + 0.1
              : 0,
          opacity:
            currentEffect === "fog"
              ? Math.random() * 0.1
              : Math.random() * 0.5 + 0.5,
          glowPhase: Math.random() * Math.PI * 2,
        });
      }
    }

    function drawWeather() {
      ctx.clearRect(0, 0, canvas.width, canvas.height);
      if (currentEffect === "none") return;

      particles.forEach((p) => {
        ctx.beginPath();
        if (currentEffect === "rain") {
          ctx.fillStyle = "rgba(174, 194, 224, 0.6)";
          ctx.fillRect(p.x, p.y, 1.5, 15);
        } else if (currentEffect === "fog") {
          let radgrad = ctx.createRadialGradient(
            p.x,
            p.y,
            0,
            p.x,
            p.y,
            p.radius
          );
          radgrad.addColorStop(0, `rgba(255,255,255,${p.opacity})`);
          radgrad.addColorStop(1, "rgba(255,255,255,0)");
          ctx.fillStyle = radgrad;
          ctx.arc(p.x, p.y, p.radius, 0, Math.PI * 2);
          ctx.fill();
        } else if (currentEffect === "firefly") {
          p.glowPhase += 0.05;
          let currentOpacity = ((Math.sin(p.glowPhase) + 1) / 2) * p.opacity;
          ctx.fillStyle = `rgba(252, 211, 77, ${currentOpacity})`;
          ctx.shadowBlur = 10;
          ctx.shadowColor = "rgba(252, 211, 77, 1)";
          ctx.arc(p.x, p.y, p.radius, 0, Math.PI * 2);
          ctx.fill();
          ctx.shadowBlur = 0;
          p.x += Math.sin(p.y / 50) * 0.5;
        } else {
          ctx.fillStyle = "rgba(255, 255, 255, 0.8)";
          ctx.arc(p.x, p.y, p.radius, 0, Math.PI * 2);
          ctx.fill();
        }

        p.y += p.speedY;
        p.x += p.speedX;

        if (currentEffect === "firefly" && p.y < -20) p.y = canvas.height + 20;
        else if (currentEffect !== "firefly" && p.y > canvas.height) p.y = -20;

        if (p.x > canvas.width + 20) p.x = -20;
        else if (p.x < -20) p.x = canvas.width + 20;
      });
      animationId = requestAnimationFrame(drawWeather);
    }

    // ĐÃ SỬA: Hàm setWeather giờ đây sẽ LƯU trạng thái vào localStorage
    window.setWeather = function (effect, btnElement = null) {
      currentEffect = effect;

      // Lưu lựa chọn vào bộ nhớ trình duyệt
      localStorage.setItem("savedWeatherEffect", effect);

      document
        .querySelectorAll(".weather-btn")
        .forEach((b) => b.classList.remove("active"));

      if (btnElement) {
        btnElement.classList.add("active");
      } else {
        let targetBtn = document.querySelector(
          `button[onclick*="'${effect}'"]`
        );
        if (targetBtn) targetBtn.classList.add("active");
      }

      cancelAnimationFrame(animationId);
      createParticles();
      if (effect !== "none") drawWeather();
      else ctx.clearRect(0, 0, canvas.width, canvas.height);
    };

    let autoWeatherInterval;
    const weatherEffectsList = ["none", "firefly", "snow", "rain", "fog"];

    // ĐÃ SỬA: Hàm tự động đổi thời tiết cũng sẽ LƯU trạng thái bật/tắt vào localStorage
    window.toggleAutoWeather = function () {
      const isAuto = document.getElementById("autoWeatherSwitch").checked;

      // Lưu trạng thái công tắc vào bộ nhớ trình duyệt
      localStorage.setItem("autoWeatherSwitch", isAuto);

      if (isAuto) {
        setWeather(
          weatherEffectsList[
            Math.floor(Math.random() * weatherEffectsList.length)
          ]
        );
        autoWeatherInterval = setInterval(() => {
          setWeather(
            weatherEffectsList[
              Math.floor(Math.random() * weatherEffectsList.length)
            ]
          );
        }, 15 * 60 * 1000); // 15 phút đổi 1 lần
      } else {
        clearInterval(autoWeatherInterval);
      }
    };

    // ==========================================
    // KHÔI PHỤC TRẠNG THÁI KHI LOAD LẠI TRANG
    // ==========================================

    // Khôi phục Hiệu ứng thời tiết
    const savedEffect = localStorage.getItem("savedWeatherEffect");
    if (savedEffect) {
      setWeather(savedEffect);
    }

    // Khôi phục Công tắc tự động đổi
    const savedAutoSwitch = localStorage.getItem("autoWeatherSwitch");
    if (savedAutoSwitch === "true") {
      const autoSwitchBtn = document.getElementById("autoWeatherSwitch");
      if (autoSwitchBtn) {
        autoSwitchBtn.checked = true;
        toggleAutoWeather(); // Kích hoạt lại vòng lặp
      }
    }
  }

  // 5. DARK MODE (Phần này đã có sẵn bộ nhớ)
  window.toggleDarkMode = function () {
    const isDark = document.getElementById("darkModeSwitch").checked;
    if (isDark) {
      document.body.classList.add("dark-mode");
      localStorage.setItem("darkMode", "enabled");
    } else {
      document.body.classList.remove("dark-mode");
      localStorage.setItem("darkMode", null);
    }
  };

  if (localStorage.getItem("darkMode") === "enabled") {
    const sw = document.getElementById("darkModeSwitch");
    if (sw) sw.checked = true;
    document.body.classList.add("dark-mode");
  }

  // 6. LOGIC TRƯỢT SLIDER TOP BÁN CHẠY
  window.slideTopSeller = function (direction) {
    const slider = document.getElementById("topSellerSlider");
    if (!slider) return;

    const scrollAmount = 300;

    if (direction === "left") {
      slider.scrollBy({ left: -scrollAmount, behavior: "smooth" });
    } else {
      slider.scrollBy({ left: scrollAmount, behavior: "smooth" });
    }
  };
});
