const PARTICLE_COUNT = 100;
const PARTICLE_MIN_SIZE = 1;
const PARTICLE_MAX_SIZE = 4;
const PARTICLE_MIN_SPEED = -0.5;
const PARTICLE_MAX_SPEED = 0.3;
const REPULSION_RADIUS = 120;
const REPULSION_FORCE = 0.012; 
const COLOR_LERP_SPEED = 0.15; 
const CONNECTION_DISTANCE = 100;

const BASE_COLOR = [180, 200, 255];
const HOVER_COLOR = [255, 120, 200];
const CONNECTION_COLOR = [120, 219, 255];

function lerpColor(a, b, t) {
    return a.map((v,i)=>v+(b[i]-v)*t);
}

function distance(x1, y1, x2, y2) {
    return Math.sqrt((x2-x1)**2 + (y2-y1)**2);
}

class Particle {
    constructor(w, h) {
        this.x = Math.random() * w;
        this.y = Math.random() * h;
        this.size = Math.random() * (PARTICLE_MAX_SIZE - PARTICLE_MIN_SIZE) + PARTICLE_MIN_SIZE;
        this.speedX = Math.random() * (PARTICLE_MAX_SPEED - PARTICLE_MIN_SPEED) + PARTICLE_MIN_SPEED;
        this.speedY = Math.random() * (PARTICLE_MAX_SPEED - PARTICLE_MIN_SPEED) + PARTICLE_MIN_SPEED;
        this.opacity = Math.random() * 0.8 + 0.2;
        this.mass = this.size;
        this.baseColor = [...BASE_COLOR];
        this.targetColor = [...this.baseColor];
        this.currentColor = [...this.baseColor];
        this.pulse = Math.random() * Math.PI * 2;
        this.connections = 0;
        this.trail = [];
        this.maxTrailLength = 5;
    }

    updateBounds(w, h){
        this.x = Math.max(this.size, Math.min(w - this.size, this.x));
        this.y = Math.max(this.size, Math.min(h - this.size, this.y));
    }

    update(w, h, mouseX, mouseY, time) {
        // Сохраняем позицию для следа
        this.trail.push({x: this.x, y: this.y});
        if (this.trail.length > this.maxTrailLength) {
            this.trail.shift();
        }

        this.x += this.speedX;
        this.y += this.speedY;

        // Отскок от границ с затуханием
        if (this.x < this.size || this.x > w - this.size) {
            this.speedX *= -0.8;
            this.x = Math.max(this.size, Math.min(w - this.size, this.x));
        }
        if (this.y < this.size || this.y > h - this.size) {
            this.speedY *= -0.8;
            this.y = Math.max(this.size, Math.min(h - this.size, this.y));
        }

        // Обновляем пульсацию
        this.pulse += 0.02;

        let inRange = false;
        if (mouseX !== -9999 && mouseY !== -9999) {
            const dx = this.x - mouseX;
            const dy = this.y - mouseY;
            const dist = Math.sqrt(dx*dx+dy*dy);
            if (dist < REPULSION_RADIUS) {
                inRange = true;
                const strength = REPULSION_FORCE*(1-dist/REPULSION_RADIUS);

                if(dist > 2) {
                    this.speedX += (dx/dist) * strength * (this.mass/5);
                    this.speedY += (dy/dist) * strength * (this.mass/5);
                }

                this.targetColor = [...HOVER_COLOR];
            }
        }
        if(!inRange) {
            this.targetColor = [...this.baseColor];
        }

        this.currentColor = lerpColor(this.currentColor, this.targetColor, COLOR_LERP_SPEED);
    }

    draw(ctx){
        // Рисуем след
        if (this.trail.length > 1) {
            ctx.strokeStyle = `rgba(${this.currentColor.map(n=>Math.round(n)).join(',')},0.1)`;
            ctx.lineWidth = 1;
            ctx.beginPath();
            ctx.moveTo(this.trail[0].x, this.trail[0].y);
            for (let i = 1; i < this.trail.length; i++) {
                ctx.lineTo(this.trail[i].x, this.trail[i].y);
            }
            ctx.stroke();
        }

        // Основная частица с пульсацией
        const pulseFactor = 1 + Math.sin(this.pulse) * 0.2;
        ctx.beginPath();
        ctx.arc(this.x, this.y, this.size * pulseFactor, 0, Math.PI*2);
        
        // Создаем градиент
        const gradient = ctx.createRadialGradient(
            this.x, this.y, 0,
            this.x, this.y, this.size * pulseFactor
        );
        gradient.addColorStop(0, `rgba(${this.currentColor.map(n=>Math.round(n)).join(',')},${this.opacity})`);
        gradient.addColorStop(1, `rgba(${this.currentColor.map(n=>Math.round(n)).join(',')},0)`);
        
        ctx.fillStyle = gradient;
        ctx.fill();

        // Добавляем свечение
        ctx.shadowColor = `rgba(${this.currentColor.map(n=>Math.round(n)).join(',')},0.5)`;
        ctx.shadowBlur = 10;
        ctx.fill();
        ctx.shadowBlur = 0;
    }
}

class ParticleSystem {
    constructor(count, w, h) {
        this.particles = [];
        for(let i=0;i<count;i++){
            this.particles.push(new Particle(w,h));
        }
        this.width = w; 
        this.height = h;
        this.time = 0;
    }

    resize(w, h) {
        this.width = w; 
        this.height = h;
        this.particles.forEach(p => p.updateBounds(w,h));
    }

    update(mouseX, mouseY){
        this.time += 0.016;
        for(const p of this.particles) {
            p.update(this.width, this.height, mouseX, mouseY, this.time);
            p.connections = 0;
        }
    }

    draw(ctx){
        // Рисуем соединения между близкими частицами
        for(let i = 0; i < this.particles.length; i++) {
            for(let j = i + 1; j < this.particles.length; j++) {
                const p1 = this.particles[i];
                const p2 = this.particles[j];
                const dist = distance(p1.x, p1.y, p2.x, p2.y);
                
                if(dist < CONNECTION_DISTANCE && p1.connections < 3 && p2.connections < 3) {
                    const opacity = (1 - dist/CONNECTION_DISTANCE) * 0.3;
                    ctx.strokeStyle = `rgba(${CONNECTION_COLOR.join(',')},${opacity})`;
                    ctx.lineWidth = 0.5;
                    ctx.beginPath();
                    ctx.moveTo(p1.x, p1.y);
                    ctx.lineTo(p2.x, p2.y);
                    ctx.stroke();
                    p1.connections++;
                    p2.connections++;
                }
            }
        }

        // Рисуем частицы
        for(const p of this.particles) p.draw(ctx);
    }
}

// Создаем плавающие элементы
function createFloatingElements() {
    const container = document.createElement('div');
    container.className = 'floating-elements';
    
    for(let i = 0; i < 3; i++) {
        const element = document.createElement('div');
        element.className = 'floating-element';
        container.appendChild(element);
    }
    
    document.body.appendChild(container);
}

// Улучшенный эффект ряби с множественными кольцами
function createAdvancedRipple(x, y) {
    for(let i = 0; i < 3; i++) {
        setTimeout(() => {
            const ripple = document.createElement('div');
            ripple.className = 'ripple';
            const size = 30 + i * 10;
            ripple.style.width = `20px`;
            ripple.style.height = `20px`;
            ripple.style.left = `${x - 20 / 2}px`;
            ripple.style.top = `${y - 20 / 2}px`;
            ripple.style.animationDelay = `${i * 0.1}s`;
            
            document.body.appendChild(ripple);
            ripple.addEventListener('animationend', () => ripple.remove());
        }, i * 100);
    }
}

// Создание звездного поля
function createStarField() {
    const starContainer = document.createElement('div');
    starContainer.style.position = 'fixed';
    starContainer.style.top = '0';
    starContainer.style.left = '0';
    starContainer.style.width = '100%';
    starContainer.style.height = '100%';
    starContainer.style.pointerEvents = 'none';
    starContainer.style.zIndex = '-3';
    
    for(let i = 0; i < 50; i++) {
        const star = document.createElement('div');
        star.style.position = 'absolute';
        star.style.width = Math.random() * 3 + 'px';
        star.style.height = star.style.width;
        star.style.backgroundColor = 'rgba(255, 255, 255, 0.8)';
        star.style.borderRadius = '50%';
        star.style.left = Math.random() * 100 + '%';
        star.style.top = Math.random() * 100 + '%';
        star.style.animation = `twinkle ${Math.random() * 3 + 2}s ease-in-out infinite alternate`;
        
        starContainer.appendChild(star);
    }
    
    document.body.appendChild(starContainer);
    
    // Добавляем CSS для мерцания звезд
    const style = document.createElement('style');
    style.textContent = `
        @keyframes twinkle {
            0% { opacity: 0.3; transform: scale(1); }
            100% { opacity: 1; transform: scale(1.2); }
        }
    `;
    document.head.appendChild(style);
}

// Инициализация canvas и системы частиц
const canvas = document.createElement('canvas');
canvas.style.position = 'fixed';
canvas.style.top = 0;
canvas.style.left = 0;
canvas.style.width = '100vw';
canvas.style.height = '100vh';
canvas.style.pointerEvents = 'none';
canvas.style.zIndex = '-1';
document.body.appendChild(canvas);

const ctx = canvas.getContext('2d');

function resizeCanvas() {
    const dpr = window.devicePixelRatio || 1;
    canvas.width = window.innerWidth * dpr;
    canvas.height = window.innerHeight * dpr;
    canvas.style.width = window.innerWidth+"px";
    canvas.style.height = window.innerHeight+"px";
    ctx.setTransform(1,0,0,1,0,0);
    ctx.scale(dpr,dpr);
    particleSystem?.resize(window.innerWidth, window.innerHeight);
}

let particleSystem = new ParticleSystem(PARTICLE_COUNT, window.innerWidth, window.innerHeight);

// Улучшенная система отслеживания мыши
let mouseX = -9999, mouseY = -9999, mouseLeaveTimeout = null;
let mouseTrail = [];
const maxTrailLength = 20;

function onMouseMove(e){
    mouseX = e.clientX;
    mouseY = e.clientY;
    
    // Добавляем след мыши
    mouseTrail.push({x: mouseX, y: mouseY, time: Date.now()});
    if(mouseTrail.length > maxTrailLength) {
        mouseTrail.shift();
    }
    
    if(mouseLeaveTimeout) clearTimeout(mouseLeaveTimeout);
}

// Рисование следа мыши
function drawMouseTrail() {
    if(mouseTrail.length < 2) return;
    
    const now = Date.now();
    mouseTrail = mouseTrail.filter(point => now - point.time < 1000);
    
    for(let i = 0; i < mouseTrail.length - 1; i++) {
        const current = mouseTrail[i];
        const next = mouseTrail[i + 1];
        const age = (now - current.time) / 1000;
        const opacity = (1 - age) * 0.3;
        
        if(opacity > 0) {
            ctx.strokeStyle = `rgba(120, 219, 255, ${opacity})`;
            ctx.lineWidth = (1 - age) * 3;
            ctx.beginPath();
            ctx.moveTo(current.x, current.y);
            ctx.lineTo(next.x, next.y);
            ctx.stroke();
        }
    }
}

window.addEventListener('mouseleave', () => {
    mouseLeaveTimeout = setTimeout(()=>{ 
        mouseX=-9999;
        mouseY=-9999;
        mouseTrail = [];
    }, 200);
});

// Улучшенная валидация инпутов с анимированными иконками
const inputs = document.querySelectorAll('input');

inputs.forEach((input, index) => {
    // Добавляем обертку для анимированных эффектов
    const wrapper = document.createElement('div');
    wrapper.style.position = 'relative';
    wrapper.style.display = 'inline-block';
    wrapper.style.width = '100%';
    
    input.parentNode.insertBefore(wrapper, input);
    wrapper.appendChild(input);
    
    // Создаем анимированный фон
    const animatedBg = document.createElement('div');
    animatedBg.style.position = 'absolute';
    animatedBg.style.top = '0';
    animatedBg.style.left = '0';
    animatedBg.style.right = '0';
    animatedBg.style.bottom = '0';
    animatedBg.style.borderRadius = '12px';
    animatedBg.style.background = 'linear-gradient(45deg, transparent, rgba(120, 219, 255, 0.1), transparent)';
    animatedBg.style.opacity = '0';
    animatedBg.style.transition = 'opacity 0.3s ease';
    animatedBg.style.pointerEvents = 'none';
    wrapper.appendChild(animatedBg);

    input.addEventListener('input', () => {
        if (input.validity.valid) {
            input.style.borderColor = 'rgba(76, 175, 80, 0.8)';
            input.style.boxShadow = '0 0 25px rgba(76, 175, 80, 0.4)';
            input.style.background = 'rgba(76, 175, 80, 0.1)';
        } else {
            input.style.borderColor = 'rgba(244, 67, 54, 0.8)';
            input.style.boxShadow = '0 0 25px rgba(244, 67, 54, 0.4)';
            input.style.background = 'rgba(244, 67, 54, 0.1)';
        }
    });

    input.addEventListener('focus', () => {
        animatedBg.style.opacity = '1';
        setTimeout(() => {
            createParticleExplosion(
                input.getBoundingClientRect().left + input.offsetWidth / 2,
                input.getBoundingClientRect().top + input.offsetHeight / 2
            );
        }, 100);
    });

    input.addEventListener('blur', () => {
        animatedBg.style.opacity = '0';
        input.style.borderColor = '';
        input.style.boxShadow = '';
        input.style.background = '';
    });
});

// Создание взрыва частиц
function createParticleExplosion(x, y) {
    for(let i = 0; i < 15; i++) {
        const particle = document.createElement('div');
        particle.style.position = 'fixed';
        particle.style.width = '5px';
        particle.style.height = '5px';
        particle.style.background = `hsl(${Math.random() * 60 + 200}, 60%, 50%)`;
        particle.style.borderRadius = '50%';
        particle.style.pointerEvents = 'none';
        particle.style.zIndex = '10000';
        particle.style.left = x + 'px';
        particle.style.top = y + 'px';
        
        const angle = (Math.PI * 2 * i) / 15;
        const velocity = Math.random() * 40 + 20;
        const vx = Math.cos(angle) * velocity;
        const vy = Math.sin(angle) * velocity;
        
        particle.style.animation = `explodeParticle 1s ease-out forwards`;
        particle.style.setProperty('--vx', vx + 'px');
        particle.style.setProperty('--vy', vy + 'px');
        
        document.body.appendChild(particle);
        
        setTimeout(() => particle.remove(), 1000);
    }
}

// Добавляем CSS анимацию для взрыва частиц
const explosionStyle = document.createElement('style');
explosionStyle.textContent = `
    @keyframes explodeParticle {
        0% {
            transform: translate(0, 0) scale(1);
            opacity: 1;
        }
        100% {
            transform: translate(var(--vx), var(--vy)) scale(0);
            opacity: 0;
        }
    }
`;
document.head.appendChild(explosionStyle);

// Улучшенная функция клика с дополнительными эффектами
function onMouseClick(e) {
    createAdvancedRipple(e.clientX, e.clientY);
    createParticleExplosion(e.clientX, e.clientY);
    
    // Добавляем эффект встряски для ближайших частиц
    particleSystem.particles.forEach(particle => {
        const dist = distance(particle.x, particle.y, e.clientX, e.clientY);
        if(dist < 200) {
            const force = (200 - dist) / 200;
            particle.speedX += (Math.random() - 0.5) * force * 2;
            particle.speedY += (Math.random() - 0.5) * force * 2;
        }
    });
}

// Добавляем эффект параллакса при скролле
let lastScrollY = 0;
window.addEventListener('scroll', () => {
    const scrollY = window.scrollY;
    const scrollDiff = scrollY - lastScrollY;
    
    // Двигаем частицы в зависимости от скролла
    particleSystem.particles.forEach(particle => {
        particle.speedY += scrollDiff * 0.001;
    });
    
    lastScrollY = scrollY;
});

// Реакция на изменение размера окна
let resizeTimeout;
window.addEventListener('resize', () => {
    clearTimeout(resizeTimeout);
    resizeTimeout = setTimeout(() => {
        resizeCanvas();
        // Пересоздаем некоторые частицы для лучшего распределения
        const newParticleCount = Math.floor(PARTICLE_COUNT * 0.3);
        for(let i = 0; i < newParticleCount; i++) {
            if(particleSystem.particles[i]) {
                particleSystem.particles[i] = new Particle(window.innerWidth, window.innerHeight);
            }
        }
    }, 250);
});

// Основная функция анимации с дополнительными эффектами
function animate(){
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    
    // Добавляем легкий градиентный оверлей
    const gradient = ctx.createRadialGradient(
        mouseX !== -9999 ? mouseX : canvas.width/2, 
        mouseY !== -9999 ? mouseY : canvas.height/2, 
        0,
        mouseX !== -9999 ? mouseX : canvas.width/2, 
        mouseY !== -9999 ? mouseY : canvas.height/2, 
        Math.max(canvas.width, canvas.height)
    );
    gradient.addColorStop(0, 'rgba(120, 219, 255, 0.02)');
    gradient.addColorStop(1, 'rgba(255, 119, 198, 0.01)');
    ctx.fillStyle = gradient;
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    
    drawMouseTrail();
    particleSystem.update(mouseX, mouseY);
    particleSystem.draw(ctx);
    
    requestAnimationFrame(animate);
}

// Добавляем эффекты при загрузке страницы
function initializeEffects() {
    createFloatingElements();
    createStarField();
    
    // Анимированное появление основного контента
    const main = document.querySelector('main');
    if(main) {
        main.style.opacity = '0';
        main.style.transform = 'translateY(50px) scale(0.9)';
        setTimeout(() => {
            main.style.transition = 'all 1s cubic-bezier(0.25, 0.46, 0.45, 0.94)';
            main.style.opacity = '1';
            main.style.transform = 'translateY(0) scale(1)';
        }, 500);
    }
    
    // Добавляем интерактивность к заголовкам
    const headers = document.querySelectorAll('h1, h2, h3, h4, h5, h6');
    headers.forEach(header => {
        header.style.cursor = 'pointer';
        header.style.transition = 'all 0.3s ease';
        
        header.addEventListener('mouseenter', () => {
            header.style.transform = 'scale(1.05) translateY(-2px)';
            header.style.textShadow = '0 0 20px rgba(120, 219, 255, 0.6)';
        });
        
        header.addEventListener('mouseleave', () => {
            header.style.transform = 'scale(1) translateY(0)';
            header.style.textShadow = 'none';
        });
    });
}

// Добавляем поддержку клавиатуры для дополнительных эффектов
document.addEventListener('keydown', (e) => {
    if(e.code === 'Space') {
        e.preventDefault();
        // Создаем волну частиц
        particleSystem.particles.forEach((particle, index) => {
            setTimeout(() => {
                particle.speedX += (Math.random() - 0.5) * 3;
                particle.speedY += (Math.random() - 0.5) * 3;
                particle.targetColor = [
                    Math.random() * 255,
                    Math.random() * 255,
                    Math.random() * 255
                ];
            }, index * 10);
        });
    }
    
    if(e.code === 'KeyR') {
        // Перезапуск системы частиц
        particleSystem = new ParticleSystem(PARTICLE_COUNT, window.innerWidth, window.innerHeight);
    }
});

// Добавляем поддержку touch событий для мобильных устройств
let touches = [];

document.addEventListener('touchstart', (e) => {
    e.preventDefault();
    for(let touch of e.touches) {
        touches.push({
            id: touch.identifier,
            x: touch.clientX,
            y: touch.clientY
        });
        createAdvancedRipple(touch.clientX, touch.clientY);
    }
});

document.addEventListener('touchmove', (e) => {
    e.preventDefault();
    for(let touch of e.touches) {
        const existingTouch = touches.find(t => t.id === touch.identifier);
        if(existingTouch) {
            existingTouch.x = touch.clientX;
            existingTouch.y = touch.clientY;
            mouseX = touch.clientX;
            mouseY = touch.clientY;
        }
    }
});

document.addEventListener('touchend', (e) => {
    for(let touch of e.changedTouches) {
        touches = touches.filter(t => t.id !== touch.identifier);
        createParticleExplosion(touch.clientX, touch.clientY);
    }
    if(touches.length === 0) {
        mouseX = -9999;
        mouseY = -9999;
    }
});

// Добавляем режим "фейерверк" при двойном клике
let lastClickTime = 0;
document.addEventListener('click', (e) => {
    const currentTime = Date.now();
    if(currentTime - lastClickTime < 300) {
        // Двойной клик - запускаем фейерверк
        createFirework(e.clientX, e.clientY);
    }
    lastClickTime = currentTime;
});

function createFirework(x, y) {
    const colors = [
        [255, 100, 100], [100, 255, 100], [100, 100, 255],
        [255, 255, 100], [255, 100, 255], [100, 255, 255]
    ];
    
    for(let i = 0; i < 30; i++) {
        const particle = document.createElement('div');
        particle.style.position = 'fixed';
        particle.style.width = '6px';
        particle.style.height = '6px';
        particle.style.borderRadius = '50%';
        particle.style.pointerEvents = 'none';
        particle.style.zIndex = '10000';
        particle.style.left = x + 'px';
        particle.style.top = y + 'px';
        
        const color = colors[Math.floor(Math.random() * colors.length)];
        particle.style.background = `rgb(${color.join(',')})`;
        particle.style.boxShadow = `0 0 10px rgb(${color.join(',')})`;
        
        const angle = (Math.PI * 2 * i) / 30;
        const velocity = Math.random() * 150 + 100;
        const vx = Math.cos(angle) * velocity;
        const vy = Math.sin(angle) * velocity;
        
        particle.style.animation = `firework 2s ease-out forwards`;
        particle.style.setProperty('--vx', vx + 'px');
        particle.style.setProperty('--vy', vy + 'px');
        
        document.body.appendChild(particle);
        setTimeout(() => particle.remove(), 2000);
    }
}

// Добавляем CSS для фейерверка
const fireworkStyle = document.createElement('style');
fireworkStyle.textContent = `
    @keyframes firework {
        0% {
            transform: translate(0, 0) scale(1);
            opacity: 1;
        }
        50% {
            transform: translate(calc(var(--vx) * 0.7), calc(var(--vy) * 0.7)) scale(1.2);
            opacity: 1;
        }
        100% {
            transform: translate(var(--vx), calc(var(--vy) + 100px)) scale(0);
            opacity: 0;
        }
    }
`;
document.head.appendChild(fireworkStyle);

// Инициализация всех событий и эффектов
function initialize() {
    resizeCanvas();
    initializeEffects();
    animate();
}

// Запуск после загрузки DOM
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initialize);
} else {
    initialize();
}

// Добавляем обработчики событий
window.addEventListener('resize', resizeCanvas);
document.addEventListener('mousemove', onMouseMove);
document.addEventListener('click', onMouseClick);

// Добавляем эффект затухания при неактивности
let inactivityTimer;
let isInactive = false;

function resetInactivityTimer() {
    clearTimeout(inactivityTimer);
    if(isInactive) {
        // Возвращаем активность
        particleSystem.particles.forEach(particle => {
            particle.targetColor = [...BASE_COLOR];
            particle.opacity = Math.random() * 0.8 + 0.2;
        });
        isInactive = false;
    }
    
    inactivityTimer = setTimeout(() => {
        // Уменьшаем активность частиц
        isInactive = true;
        particleSystem.particles.forEach(particle => {
            particle.targetColor = [50, 50, 80];
            particle.opacity *= 0.3;
        });
    }, 30000); // 30 секунд неактивности
}

document.addEventListener('mousemove', resetInactivityTimer);
document.addEventListener('click', resetInactivityTimer);
document.addEventListener('keypress', resetInactivityTimer);
resetInactivityTimer();

console.log('🎨 Расширенная анимированная система фона загружена!');
console.log('💡 Подсказки:');
console.log('   - Нажмите пробел для цветового взрыва');
console.log('   - Нажмите R для перезапуска частиц');
console.log('   - Двойной клик для фейерверка');
console.log('   - Используйте touch на мобильных устройствах');