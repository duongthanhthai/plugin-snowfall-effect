/**
 * Snowfall Effect for WordPress
 * Version: 1.1.0
 * Với tương tác và tích tụ
 */

(function() {
    'use strict';
    
    class Snowflake {
        constructor(canvas, config, isAccumulated = false) {
            this.canvas = canvas;
            this.ctx = canvas.getContext('2d');
            this.config = config;
            this.isAccumulated = isAccumulated;
            this.isMelting = false;
            this.meltProgress = 0;
            this.reset();
        }
        
        reset() {
            if (this.isAccumulated) {
                // Bông tuyết tích tụ
                this.x = Math.random() * this.canvas.width;
                this.y = this.canvas.height - Math.random() * 50; // Tích tụ trong 50px cuối
                this.radius = this.randomBetween(this.config.radius[0], this.config.radius[1]);
                this.speed = 0;
                this.wind = 0;
                this.opacity = 0.8 + Math.random() * 0.2;
            } else {
                // Bông tuyết rơi bình thường
                this.x = Math.random() * this.canvas.width;
                this.y = Math.random() * -this.canvas.height;
                this.radius = this.randomBetween(this.config.radius[0], this.config.radius[1]);
                this.speed = this.randomBetween(this.config.speed[0], this.config.speed[1]);
                this.wind = this.randomBetween(this.config.wind[0], this.config.wind[1]);
                this.opacity = Math.random();
                this.hasAccumulated = false;
            }
            
            // 3D rotation
            if (this.config.enable3D) {
                this.rotationX = Math.random() * 360;
                this.rotationY = Math.random() * 360;
                this.rotationZ = Math.random() * 360;
                this.rotationSpeedX = this.randomBetween(-1, 1);
                this.rotationSpeedY = this.randomBetween(-1, 1);
                this.rotationSpeedZ = this.randomBetween(-1, 1);
            }
        }
        
        randomBetween(min, max) {
            return Math.random() * (max - min) + min;
        }
        
        update() {
            if (this.isMelting) {
                this.meltProgress += 0.02;
                this.radius *= 0.95;
                this.opacity *= 0.95;
                
                if (this.meltProgress >= 1 || this.radius < 0.1) {
                    this.reset();
                    this.isMelting = false;
                    this.meltProgress = 0;
                }
                return;
            }
            
            if (this.isAccumulated) {
                // Bông tuyết đã tích tụ không di chuyển
                return;
            }
            
            this.y += this.speed;
            this.x += this.wind;
            
            if (this.config.enable3D) {
                this.rotationX += this.rotationSpeedX;
                this.rotationY += this.rotationSpeedY;
                this.rotationZ += this.rotationSpeedZ;
            }
            
            // Kiểm tra tích tụ
            if (this.config.enableAccumulation && !this.hasAccumulated) {
                // Kiểm tra khi gần đáy
                const groundLevel = this.canvas.height - this.radius - 5;
                if (this.y >= groundLevel) {
                    console.log('Snowflake accumulated at y:', this.y);
                    this.hasAccumulated = true;
                    this.y = this.canvas.height - this.radius - Math.random() * 40; // Random trong 40px
                    this.speed = 0;
                    this.wind = 0;
                    this.isAccumulated = true;
                    this.opacity = 0.9; // Tăng opacity cho tuyết tích tụ
                    return;
                }
            }
            
            // Reset nếu bông tuyết rơi ra ngoài canvas (không tích tụ)
            if (!this.config.enableAccumulation && this.y > this.canvas.height) {
                this.y = -10;
                this.x = Math.random() * this.canvas.width;
            }
            
            if (this.x > this.canvas.width) {
                this.x = 0;
            } else if (this.x < 0) {
                this.x = this.canvas.width;
            }
        }
        
        draw() {
            this.ctx.save();
            this.ctx.globalAlpha = this.opacity;
            
            if (this.config.enable3D) {
                const scaleX = Math.cos(this.rotationY * Math.PI / 180);
                const scaleY = Math.cos(this.rotationX * Math.PI / 180);
                
                this.ctx.translate(this.x, this.y);
                this.ctx.scale(Math.abs(scaleX), Math.abs(scaleY));
                this.ctx.rotate(this.rotationZ * Math.PI / 180);
                
                this.ctx.beginPath();
                this.ctx.arc(0, 0, this.radius, 0, Math.PI * 2);
                this.ctx.fillStyle = this.config.color;
                this.ctx.fill();
            } else {
                this.ctx.beginPath();
                this.ctx.arc(this.x, this.y, this.radius, 0, Math.PI * 2);
                this.ctx.fillStyle = this.config.color;
                this.ctx.fill();
            }
            
            this.ctx.restore();
        }
        
        isClicked(mouseX, mouseY) {
            const distance = Math.sqrt(
                Math.pow(mouseX - this.x, 2) + 
                Math.pow(mouseY - this.y, 2)
            );
            const isHit = distance < this.radius + 20; // Tăng tolerance lên 20px
            if (isHit) {
                console.log('Snowflake hit!', {x: this.x, y: this.y, radius: this.radius, distance});
            }
            return isHit;
        }
        
        explode() {
            this.isMelting = true;
        }
    }
    
    // Particle cho hiệu ứng nổ
    class Particle {
        constructor(x, y, color) {
            this.x = x;
            this.y = y;
            this.color = color;
            this.vx = (Math.random() - 0.5) * 8;
            this.vy = (Math.random() - 0.5) * 8;
            this.life = 1;
            this.radius = Math.random() * 2 + 1;
        }
        
        update() {
            this.x += this.vx;
            this.y += this.vy;
            this.vy += 0.2; // Gravity
            this.life -= 0.02;
        }
        
        draw(ctx) {
            ctx.save();
            ctx.globalAlpha = this.life;
            ctx.beginPath();
            ctx.arc(this.x, this.y, this.radius, 0, Math.PI * 2);
            ctx.fillStyle = this.color;
            ctx.fill();
            ctx.restore();
        }
        
        isDead() {
            return this.life <= 0;
        }
    }
    
    class SnowfallCanvas {
        constructor(canvas, config) {
            this.canvas = canvas;
            this.ctx = canvas.getContext('2d');
            this.config = config;
            this.snowflakes = [];
            this.particles = [];
            this.animationFrame = null;
            
            this.init();
        }
        
        init() {
            console.log('Initializing Snowfall with config:', this.config);
            this.setCanvasSize();
            this.createSnowflakes();
            this.setupInteraction();
            this.animate();
            
            window.addEventListener('resize', () => this.handleResize());
        }
        
        setCanvasSize() {
            this.canvas.width = this.canvas.offsetWidth;
            this.canvas.height = this.canvas.offsetHeight;
        }
        
        createSnowflakes() {
            this.snowflakes = [];
            for (let i = 0; i < this.config.snowflakeCount; i++) {
                this.snowflakes.push(new Snowflake(this.canvas, this.config, false));
            }
        }
        
        setupInteraction() {
            if (!this.config.enableInteraction) {
                console.log('Interaction disabled');
                return;
            }
            
            console.log('Setting up interaction...');
            
            // Click effect
            const handleClick = (e) => {
                const rect = this.canvas.getBoundingClientRect();
                const mouseX = e.clientX - rect.left;
                const mouseY = e.clientY - rect.top;
                
                console.log('Click at:', mouseX, mouseY);
                
                let clickedCount = 0;
                this.snowflakes.forEach(snowflake => {
                    if (snowflake.isClicked(mouseX, mouseY)) {
                        clickedCount++;
                        console.log('Snowflake clicked!', snowflake);
                        // Tạo hiệu ứng nổ
                        for (let i = 0; i < 15; i++) {
                            this.particles.push(
                                new Particle(snowflake.x, snowflake.y, this.config.color)
                            );
                        }
                        snowflake.explode();
                    }
                });
                
                console.log('Clicked snowflakes:', clickedCount);
            };
            
            this.canvas.addEventListener('click', handleClick);
            
            // Hover effect - bông tuyết né tránh chuột
            const handleMouseMove = (e) => {
                const rect = this.canvas.getBoundingClientRect();
                const mouseX = e.clientX - rect.left;
                const mouseY = e.clientY - rect.top;
                
                this.snowflakes.forEach(snowflake => {
                    if (!snowflake.isAccumulated && !snowflake.isMelting) {
                        const dx = snowflake.x - mouseX;
                        const dy = snowflake.y - mouseY;
                        const distance = Math.sqrt(dx * dx + dy * dy);
                        
                        if (distance < 80) { // Tăng range lên 80px
                            // Push away from cursor
                            const force = (80 - distance) / 80;
                            snowflake.x += (dx / distance) * force * 5;
                            snowflake.y += (dy / distance) * force * 5;
                        }
                    }
                });
            };
            
            this.canvas.addEventListener('mousemove', handleMouseMove);
            
            // Store handlers để có thể remove sau
            this.clickHandler = handleClick;
            this.mouseMoveHandler = handleMouseMove;
            
            console.log('Interaction setup complete');
        }
        
        handleResize() {
            this.setCanvasSize();
            const currentCount = this.snowflakes.length;
            if (currentCount < this.config.snowflakeCount) {
                for (let i = currentCount; i < this.config.snowflakeCount; i++) {
                    this.snowflakes.push(new Snowflake(this.canvas, this.config, false));
                }
            } else if (currentCount > this.config.snowflakeCount) {
                this.snowflakes = this.snowflakes.slice(0, this.config.snowflakeCount);
            }
        }
        
        animate() {
            this.ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);
            
            // Update và vẽ snowflakes
            for (let snowflake of this.snowflakes) {
                snowflake.update();
                snowflake.draw();
            }
            
            // Update và vẽ particles
            this.particles = this.particles.filter(particle => {
                particle.update();
                particle.draw(this.ctx);
                return !particle.isDead();
            });
            
            this.animationFrame = requestAnimationFrame(() => this.animate());
        }
        
        updateConfig(newConfig) {
            this.config = {...this.config, ...newConfig};
            
            // Remove interaction listeners nếu bị tắt
            if (!newConfig.enableInteraction) {
                const newCanvas = this.canvas.cloneNode(true);
                this.canvas.parentNode.replaceChild(newCanvas, this.canvas);
                this.canvas = newCanvas;
                this.ctx = this.canvas.getContext('2d');
            }
            
            this.handleResize();
            
            // Setup lại interaction nếu được bật
            if (newConfig.enableInteraction) {
                this.setupInteraction();
            }
        }
        
        destroy() {
            if (this.animationFrame) {
                cancelAnimationFrame(this.animationFrame);
            }
            window.removeEventListener('resize', this.handleResize);
        }
    }
    
    // Export cho global scope
    window.SnowfallCanvas = SnowfallCanvas;
    
    // Initialize when DOM is ready
    function initSnowfall() {
        const canvas = document.getElementById('snowfall-canvas');
        if (!canvas) {
            console.log('Canvas not found');
            return;
        }
        
        const config = window.snowfallSettings || {
            color: '#dee4fd',
            snowflakeCount: 150,
            radius: [0.5, 3.0],
            speed: [1.0, 3.0],
            wind: [-0.5, 2.0],
            enable3D: false,
            enableInteraction: true,
            enableAccumulation: true
        };
        
        console.log('Initializing with config:', config);
        window.snowfallInstance = new SnowfallCanvas(canvas, config);
    }
    
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initSnowfall);
    } else {
        initSnowfall();
    }
    
})();