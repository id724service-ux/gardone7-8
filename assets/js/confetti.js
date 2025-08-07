/*!
 * Confetti.js - Confetti Animation Library
 * Version 1.0.0
 * For Wheel of Luck Plugin
 */

(function(global) {
    'use strict';
    
    var Confetti = function(options) {
        this.options = Object.assign({
            target: document.body,
            max: 150,
            size: 1,
            animate: true,
            props: ['circle', 'square', 'triangle', 'line'],
            colors: [[165,104,246],[230,61,135],[0,199,228],[253,214,126]],
            clock: 25,
            rotate: false,
            start_from_edge: false,
            respawn: true
        }, options);
        
        this.elements = [];
        this.canvas = null;
        this.ctx = null;
        this.width = 0;
        this.height = 0;
        this.frame = null;
        this.clicked = false;
        
        this.init();
    };
    
    Confetti.prototype.init = function() {
        this.setupCanvas();
        this.setupElements();
        if (this.options.animate) {
            this.render();
        }
    };
    
    Confetti.prototype.setupCanvas = function() {
        this.canvas = document.createElement('canvas');
        this.ctx = this.canvas.getContext('2d');
        this.canvas.style.position = 'fixed';
        this.canvas.style.top = '0';
        this.canvas.style.left = '0';
        this.canvas.style.pointerEvents = 'none';
        this.canvas.style.zIndex = '9999';
        this.options.target.appendChild(this.canvas);
        this.updateDimensions();
        
        var self = this;
        window.addEventListener('resize', function() {
            self.updateDimensions();
        });
    };
    
    Confetti.prototype.updateDimensions = function() {
        this.width = window.innerWidth;
        this.height = window.innerHeight;
        this.canvas.width = this.width;
        this.canvas.height = this.height;
    };
    
    Confetti.prototype.setupElements = function() {
        for (var i = 0; i < this.options.max; i++) {
            this.elements.push(this.createElement());
        }
    };
    
    Confetti.prototype.createElement = function() {
        var element = {
            prop: this.options.props[Math.floor(Math.random() * this.options.props.length)],
            x: Math.random() * this.width,
            y: this.options.start_from_edge ? -10 : Math.random() * this.height,
            src: {
                x: Math.random() * this.width,
                y: this.options.start_from_edge ? -10 : Math.random() * this.height
            },
            radius: Math.random() * 4 + 1,
            size: Math.random() * this.options.size + this.options.size,
            color: this.options.colors[Math.floor(Math.random() * this.options.colors.length)],
            rotation: Math.random() * 360,
            speed: {
                x: Math.random() * 6 - 3,
                y: Math.random() * 6 + 1
            }
        };
        
        return element;
    };
    
    Confetti.prototype.render = function() {
        var self = this;
        this.frame = requestAnimationFrame(function() {
            self.render();
        });
        
        this.ctx.clearRect(0, 0, this.width, this.height);
        
        for (var i = 0; i < this.elements.length; i++) {
            var element = this.elements[i];
            
            this.ctx.save();
            this.ctx.translate(element.x, element.y);
            
            if (this.options.rotate) {
                this.ctx.rotate(element.rotation * Math.PI / 180);
            }
            
            this.ctx.fillStyle = 'rgb(' + element.color.join(',') + ')';
            
            this.drawElement(element);
            this.ctx.restore();
            
            this.updateElement(element);
        }
    };
    
    Confetti.prototype.drawElement = function(element) {
        var size = element.size;
        
        switch (element.prop) {
            case 'circle':
                this.ctx.beginPath();
                this.ctx.arc(0, 0, element.radius, 0, Math.PI * 2);
                this.ctx.fill();
                break;
                
            case 'square':
                this.ctx.fillRect(-size/2, -size/2, size, size);
                break;
                
            case 'triangle':
                this.ctx.beginPath();
                this.ctx.moveTo(0, -size/2);
                this.ctx.lineTo(-size/2, size/2);
                this.ctx.lineTo(size/2, size/2);
                this.ctx.closePath();
                this.ctx.fill();
                break;
                
            case 'line':
                this.ctx.beginPath();
                this.ctx.moveTo(-size/2, 0);
                this.ctx.lineTo(size/2, 0);
                this.ctx.lineWidth = 2;
                this.ctx.strokeStyle = this.ctx.fillStyle;
                this.ctx.stroke();
                break;
        }
    };
    
    Confetti.prototype.updateElement = function(element) {
        element.x += element.speed.x;
        element.y += element.speed.y;
        element.rotation += element.speed.x * 0.1;
        
        if (element.y > this.height + 10 || element.x < -10 || element.x > this.width + 10) {
            if (this.options.respawn) {
                element.x = Math.random() * this.width;
                element.y = -10;
                element.speed.y = Math.random() * 6 + 1;
                element.speed.x = Math.random() * 6 - 3;
            }
        }
    };
    
    Confetti.prototype.stop = function() {
        if (this.frame) {
            cancelAnimationFrame(this.frame);
            this.frame = null;
        }
    };
    
    Confetti.prototype.destroy = function() {
        this.stop();
        if (this.canvas && this.canvas.parentNode) {
            this.canvas.parentNode.removeChild(this.canvas);
        }
    };
    
    // Static method to create and start confetti
    Confetti.create = function(options) {
        return new Confetti(options);
    };
    
    // Static method for quick confetti burst
    Confetti.burst = function(options) {
        var defaultOptions = {
            max: 100,
            animate: true,
            start_from_edge: true,
            respawn: false
        };
        
        var confetti = new Confetti(Object.assign(defaultOptions, options));
        
        // Auto-destroy after 5 seconds
        setTimeout(function() {
            confetti.destroy();
        }, 5000);
        
        return confetti;
    };
    
    // Export
    if (typeof module !== 'undefined' && module.exports) {
        module.exports = Confetti;
    } else {
        global.Confetti = Confetti;
    }
    
})(typeof window !== 'undefined' ? window : this);