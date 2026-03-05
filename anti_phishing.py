import requests
import random
import re
from bs4 import BeautifulSoup
from concurrent.futures import ThreadPoolExecutor
import time
import string

# ==================== CONFIGURACIÓN ====================
TARGET_URL = "http://localhost/anti/test_phishing.html"
TOTAL_REQUESTS = 200    
REQUESTS_PER_SECOND = 1  
MAX_THREADS = 3          
USE_PROXIES = False
BLOCK_IP_DETECTION = True
# =======================================================

class UniversalPhishingFlooder:
    def __init__(self, target_url):
        self.target_url = target_url
        self.form_action = None
        self.fields_to_flood = {}
        self.session = requests.Session()
        self.proxies_list = self.load_proxies()
        self.current_proxy_index = 0
        
        # Headers iniciales
        self.session.headers.update(self.get_random_headers())
    
    def get_random_headers(self):
        """Genera headers aleatorios más realistas"""
        user_agents = [
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
            'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36',
            'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36',
            'Mozilla/5.0 (iPhone; CPU iPhone OS 14_0 like Mac OS X) AppleWebKit/605.1.15',
            'Mozilla/5.0 (Android 10; Mobile; rv:91.0) Gecko/91.0 Firefox/91.0'
        ]
        
        return {
            'User-Agent': random.choice(user_agents),
            'Accept': 'text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8',
            'Accept-Language': 'es-ES,es;q=0.8,en-US;q=0.5,en;q=0.3',
            'Accept-Encoding': 'gzip, deflate',
            'Connection': 'keep-alive',
            'Upgrade-Insecure-Requests': '1',
            'Sec-Fetch-Dest': 'document',
            'Sec-Fetch-Mode': 'navigate',
            'Sec-Fetch-Site': 'none',
            'Sec-Fetch-User': '?1',
            'Cache-Control': 'max-age=0',
            'Referer': 'https://www.google.com/',
            'Origin': 'https://www.google.com'
        }
    
    def load_proxies(self):
        """Carga una lista de proxies públicos gratuitos"""
        print("🔍 Cargando proxies públicos...")
        
        proxies = [
            'http://51.158.68.68:8811', 
            'http://193.122.71.184:3128',
            'http://165.227.119.98:3128',
            'http://51.158.68.133:8811',
            'socks5://51.158.68.26:8811',
            'socks5://51.158.68.130:8811',
            'socks5://138.197.157.32:1080',
        ]
        
        print(f"✅ {len(proxies)} proxies cargados")
        return proxies
    
    def get_next_proxy(self):
        """Obtiene el siguiente proxy de la lista"""
        if not self.proxies_list or not USE_PROXIES:
            return None
        
        proxy = self.proxies_list[self.current_proxy_index]
        self.current_proxy_index = (self.current_proxy_index + 1) % len(self.proxies_list)
        return {'http': proxy, 'https': proxy}
    
    def modify_html_to_block_ip_detection(self, html_content):
        """Modifica el HTML para bloquear scripts de detección de IP"""
        if not BLOCK_IP_DETECTION:
            return html_content
        
        print("🛡️  Bloqueando scripts de detección de IP...")
        
        # Bloquear ipwho.is y servicios similares
        blocking_script = """
        <script>
            // Bloquear fetch y XMLHttpRequest a servicios de detección de IP
            const originalFetch = window.fetch;
            window.fetch = function(...args) {
                if (typeof args[0] === 'string' && 
                    (args[0].includes('ipwho.is') || 
                     args[0].includes('ipapi.co') ||
                     args[0].includes('ipinfo.io') ||
                     args[0].includes('geolocation'))) {
                    console.log('🚫 Bloqueado fetch a:', args[0]);
                    return Promise.reject(new Error('Blocked by security policy'));
                }
                return originalFetch.apply(this, args);
            };
            
            // Bloquear navigator.geolocation
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition = function(success, error) {
                    if (error) error({code: 1, message: 'Permission denied'});
                };
                navigator.geolocation.watchPosition = function(success, error) {
                    if (error) error({code: 1, message: 'Permission denied'});
                };
            }
            
            // Sobrescribir información del navegador
            Object.defineProperty(navigator, 'userAgent', {
                get: function() {
                    return 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36';
                },
                configurable: false
            });
            
            Object.defineProperty(navigator, 'platform', {
                get: function() {
                    return 'Win32';
                },
                configurable: false
            });
            
            // Bloquear WebRTC (para evitar fugas de IP real)
            const originalRTCPeerConnection = window.RTCPeerConnection;
            window.RTCPeerConnection = function(...args) {
                console.log('🚫 Bloqueado WebRTC');
                throw new Error('WebRTC is disabled');
            };
            window.RTCPeerConnection.prototype = originalRTCPeerConnection.prototype;
        </script>
        """
        
        # Insertar script de bloqueo antes del </head>
        if '</head>' in html_content:
            modified_html = html_content.replace('</head>', blocking_script + '</head>')
        else:
            modified_html = html_content + blocking_script
        
        return modified_html
    
    def detect_form_fields(self):
        """Detecta campos del formulario y bloquea detección de IP"""
        try:
            print(f"🔍 Analizando formulario en: {self.target_url}")
            
            proxy = self.get_next_proxy() if USE_PROXIES else None
            response = self.session.get(self.target_url, proxies=proxy, timeout=15)
            
            # Modificar HTML para bloquear detección de IP
            modified_html = self.modify_html_to_block_ip_detection(response.text)
            soup = BeautifulSoup(modified_html, 'html.parser')
            
            # Buscar formularios
            forms = soup.find_all('form')
            if not forms:
                print("❌ No se encontraron formularios en la página")
                return False
            
            form = forms[0]
            self.form_action = form.get('action', '')
            
            if self.form_action:
                if not self.form_action.startswith('http'):
                    if self.form_action.startswith('/'):
                        base_url = '/'.join(self.target_url.split('/')[:3])
                        self.form_action = base_url + self.form_action
                    else:
                        base_url = '/'.join(self.target_url.split('/')[:-1])
                        self.form_action = base_url + '/' + self.form_action
            else:
                self.form_action = self.target_url
            
            print(f"📍 Form action original: {form.get('action', '')}")
            print(f"📍 Form action construida: {self.form_action}")
            
            # Analizar campos del formulario
            inputs = form.find_all(['input', 'textarea', 'select'])
            for input_field in inputs:
                field_name = input_field.get('name', '')
                field_type = input_field.get('type', 'text').lower()
                field_id = input_field.get('id', '').lower()
                field_placeholder = input_field.get('placeholder', '').lower()
                
                if field_name and field_type not in ['submit', 'button', 'hidden', 'reset']:
                    self.analyze_field_type(field_name, field_type, field_id, field_placeholder)
            
            if not self.fields_to_flood:
                print("⚠️  No se detectaron campos con name. Intentando con IDs...")
                for input_field in inputs:
                    field_id = input_field.get('id', '')
                    if field_id and input_field.get('type') not in ['submit', 'button', 'hidden']:
                        self.fields_to_flood[field_id] = {'type': 'text'}
            
            print(f"✅ Campos detectados: {list(self.fields_to_flood.keys())}")
            return True
            
        except Exception as e:
            print(f"❌ Error analizando formulario: {e}")
            return False
    
    def analyze_field_type(self, name, type_, id_, placeholder):
        """Determina qué tipo de datos generar basado en el campo"""
        field_info = {'type': 'text'}
        
        name_lower = name.lower()
        if any(keyword in name_lower for keyword in ['email', 'correo', 'e-mail', 'mail']):
            field_info['type'] = 'email'
        elif any(keyword in name_lower for keyword in ['phone', 'tel', 'telefono', 'movil', 'celular']):
            field_info['type'] = 'phone'
        elif any(keyword in name_lower for keyword in ['user', 'usuario', 'username', 'login']):
            field_info['type'] = 'username'
        elif any(keyword in name_lower for keyword in ['pass', 'password', 'clave', 'contraseña']):
            field_info['type'] = 'password'
        
        self.fields_to_flood[name] = field_info
    
    def generate_fake_data(self, field_type):
        """Genera datos más variados para parecer reales"""
        if field_type == 'email':
            domains = ['gmail.com', 'hotmail.com', 'yahoo.es', 'outlook.com', 'icloud.com',
                      'protonmail.com', 'aol.com', 'zoho.com', 'yandex.com']
            formats = [
                f"{random.choice(['nombre', 'user', 'contacto'])}{random.randint(10, 999)}",
                f"{random.choice(['juan', 'maria', 'carlos', 'ana'])}.{random.choice(['perez', 'gomez', 'lopez'])}",
                f"{random.choice(['empresa', 'official', 'support'])}{random.randint(2020, 2024)}"
            ]
            username = random.choice(formats)
            return f"{username}@{random.choice(domains)}"
        
        elif field_type == 'phone':
            formats = ['+58{}{}{}{}{}{}{}{}{}{}', '+1{}{}{}{}{}{}{}{}{}{}', '+34{}{}{}{}{}{}{}{}{}{}',
                      '+57{}{}{}{}{}{}{}{}{}{}', '+52{}{}{}{}{}{}{}{}{}{}']
            numbers = ''.join([str(random.randint(0, 9)) for _ in range(10)])
            return random.choice(formats).format(*numbers)
        
        elif field_type == 'username':
            return self.generate_username()
        
        elif field_type == 'password':
            common_passwords = [
                "password123", "123456", "qwerty", "admin123", "teamo2024", "contraseña", "123456789", "password", "111111", "abc123",
                "12345678", "password1", "123123", "000000", "admin2024", "miclave", "clave123", "1234", "banco123", "bdv2024",
                "12345", "1234567", "1234567890", "qwerty123", "1q2w3e4r", "iloveyou", "sunshine", "princess", "welcome", "football",
                "baseball", "dragon", "superman", "letmein", "monkey", "shadow", "master", "hello", "charlie", "jennifer",
                "thomas", "hockey", "ranger", "solo", "harley", "george", "computer", "michelle", "jessica", "pepper",
                "123", "test", "access", "yasmin", "admin1", "qwertyuiop", "password123", "123qwe", "zxcvbnm", "michael",
                "mustang", "password12", "starwars", "angel", "jordan", "trustno1", "robert", "america", "enter", "dallas",
                "pussy", "guitar", "butter", "orange", "mercedes", "jackson", "secret", "freedom", "batman", "matrix",
                "chelsea", "passw0rd", "hello123", "killer", "soccer", "ashley", "andrew", "love123", "diamond", "patrick",
                "1111", "222222", "333333", "444444", "555555", "666666", "7777777", "88888888", "999999999", "00000000",
                "banco", "clave", "password2024", "venezuela", "caracas", "valencia", "maracaibo", "barquisimeto", "bdv", "banvenlinea"
            ]
            return random.choice(common_passwords)
        
        else:
            return ''.join(random.choices(string.ascii_letters + string.digits, k=12))
    
    def generate_username(self):
        """Genera usuarios más realistas"""
        usuarios_comunes = [
            "maria123", "juan456", "carlos789", "ana2024", "luis000", "roberto12", "patricia1", "miguel23", "laura456",
            "andres78", "fernando9", "gabriel1", "isabel12", "ricardo3", "sandra45", "jorge678", "claudia7", "pedro890",
            "victor11", "diana22", "antonio3", "gloria4", "ramon55", "silvia66", "oscar77", "tereza88", "manuel99", "elena00",
            "rafael1", "beatriz2", "arturo3", "carolina4", "ernesto5", "adriana6", "guillermo", "monica8", "hector9", "lucia10",
            "francisco", "veronica", "eduardo1", "angela2", "javier3", "rosa4", "alfonso5", "marina6", "pablo7", "irene8",
            "alberto9", "sonia10", "roberto", "carmen1", "daniel2", "marta3", "jose4", "ana5", "luis6", "maria7", "carlos8",
            "juan9", "miguel10", "david1", "paula2", "sergio3", "elena4", "raul5", "natalia6", "alvaro7", "cristina8",
            "jesus9", "patricia10", "alejandro", "lorena1", "ruben2", "miriam3", "antonio4", "isabel5", "francisco6",
            "raquel7", "vicente8", "pilar9", "joaquin10", "consuelo", "felix1", "teresa2", "samuel3", "noelia4", "esteban5",
            "clara6", "marcos7", "rocio8", "german9", "aurora10", "V12345678", "E8765432", "V11223344", "admin", "usuario123",
            "mperez", "jgonzalez", "rgarcia", "clopez", "drodriguez", "usuario", "usuario2024", "test123", "demo", "usuario1"
        ]
        
        patterns = [
            random.choice(usuarios_comunes),
            f"{random.choice(['juan', 'maria', 'carlos', 'ana', 'luis', 'laura', 'jose', 'pedro', 'marco', 'pablo', 'david', 
            'roberto', 'casa', 'carro', 'calle', 'perro', 'gato', 'telefono', 'correo', 'nombre', 'apellido', 'CI', 'yasmin', 
            'paola', 'claudia', 'edgar', 'bodega', 'dios', 'venezuela', 'colombia', 'hijos', 'nose', 'usuario6', 'usuario7', 
            'usuario8', 'usuario9', 'usuario10'])}{random.randint(1, 999)}",
            f"{random.choice(['j', 'm', 'c', 'a', 'l'])}{random.choice(['perez', 'gomez', 'lopez', 'rodriguez', 'martinez',
             'garcia', 'sanchez'])}",
            f"{random.choice(['admin', 'soporte', 'ventas', 'info', 'usuario', 'casa', 'carro', 'calle', 'perro', 'gato',	
            'telefono',	'correo',	'nombre',	'apellido',	'dni',	'pass',	'password',	'clave', 'contraseña'])}{random.randint(1, 99)}",
            f"user{random.randint(1000, 9999)}"
        ]
        return random.choice(patterns)
    
    def handle_response(self, response):
        """Maneja diferentes respuestas del servidor"""
        if response.status_code == 200:
            return True, "✅ Dato aceptado"
        elif response.status_code == 502:
            return False, "⚠️  Servidor sobrecargado (502)"
        elif response.status_code == 429:
            return False, "⏰ Demasiadas solicitudes (429)"
        elif response.status_code == 404:
            return False, "❌ Página no encontrada (404)"
        else:
            return False, f"❌ Error {response.status_code}"
    
    def send_fake_data(self, attempt=1):
        """Envía datos falsos al formulario con reintentos inteligentes"""
        try:
            if attempt > 3:  # Máximo 3 intentos
                return None
            
            # Delay progresivo según intento
            time.sleep(attempt * random.uniform(0.3, 1.0))
            
            form_data = {}
            for field_name, field_info in self.fields_to_flood.items():
                form_data[field_name] = self.generate_fake_data(field_info['type'])
            
            headers = self.get_random_headers()
            proxy = self.get_next_proxy() if USE_PROXIES else None
            
            response = self.session.post(
                self.form_action, 
                data=form_data,
                headers=headers,
                proxies=proxy,
                timeout=15,
                allow_redirects=False
            )
            
            # Manejar la respuesta
            success, message = self.handle_response(response)
            proxy_info = f" [Proxy: {proxy['http'] if proxy else 'Directo'}]" if USE_PROXIES else ""
            
            print(f"{message} - Datos: {form_data}{proxy_info}")
            
            if success:
                return response.status_code
            else:
                print(f"Reintentando... (Intento {attempt})")
                return self.send_fake_data(attempt + 1)
                
        except requests.exceptions.ConnectionError:
            print(f"💥 Error de conexión - Reintentando... (Intento {attempt})")
            time.sleep(2)
            return self.send_fake_data(attempt + 1)
        except Exception as e:
            print(f"💥 Error: {e} - Reintentando... (Intento {attempt})")
            time.sleep(1)
            return self.send_fake_data(attempt + 1)
    
    def start_flooding(self, total_requests, requests_per_second, max_threads):
        """Inicia el envío masivo de datos falsos"""
        if not self.fields_to_flood:
            print("❌ No hay campos para floodear")
            return
        
        print(f"🚀 Iniciando flooding con protección completa...")
        print(f"🎯 Objetivo: {self.form_action}")
        print(f"📊 Total de envíos: {total_requests}")
        print(f"⏰ Frecuencia: {requests_per_second} envíos/segundo")
        print(f"🧵 Hilos: {max_threads}")
        print(f"🛡️  Proxies: {'SÍ' if USE_PROXIES else 'NO'}")
        print(f"🛡️  Bloqueo IP: {'SÍ' if BLOCK_IP_DETECTION else 'NO'}")
        print("-" * 60)
        
        success_count = 0
        error_count = 0
        
        delay_between_requests = 1.0 / requests_per_second if requests_per_second > 0 else 0
        
        with ThreadPoolExecutor(max_workers=max_threads) as executor:
            futures = []
            for i in range(total_requests):
                future = executor.submit(self.send_fake_data)
                futures.append(future)
                time.sleep(delay_between_requests)
            
            for i, future in enumerate(futures):
                try:
                    status_code = future.result(timeout=30)
                    if status_code and status_code == 200:
                        success_count += 1
                    else:
                        error_count += 1
                except:
                    error_count += 1
                
                if (i + 1) % 10 == 0:
                    print(f"📊 Progreso: {i + 1}/{total_requests} | Éxitos: {success_count} | Errores: {error_count}")
        
        print("-" * 60)
        print(f"🎉 Flooding completado!")
        print(f"✅ Éxitos: {success_count}")
        print(f"❌ Errores: {error_count}")
        print(f"📈 Tasa de éxito: {(success_count/total_requests)*100:.1f}%")

if __name__ == "__main__":
    print("🛡️  UNIVERSAL PHISHING FLOODER - PROTECCIÓN COMPLETA 🛡️")
    print("=" * 60)
    
    print(f"🔗 URL: {TARGET_URL}")
    print(f"📦 Total de envíos: {TOTAL_REQUESTS}")
    print(f"⏰ Envíos/segundo: {REQUESTS_PER_SECOND}")
    print(f"🧵 Hilos máximos: {MAX_THREADS}")
    print(f"🛡️  Proxies: {'ACTIVADOS' if USE_PROXIES else 'DESACTIVADOS'}")
    print(f"🛡️  Bloqueo IP: {'ACTIVADO' if BLOCK_IP_DETECTION else 'DESACTIVADO'}")
    print("=" * 60)
    
    confirm = input("¿Iniciar el flooding? (s/n): ").lower().strip()
    
    if confirm == 's':
        flooder = UniversalPhishingFlooder(TARGET_URL)
        if flooder.detect_form_fields():
            flooder.start_flooding(TOTAL_REQUESTS, REQUESTS_PER_SECOND, MAX_THREADS)
        else:
            print("No se pudo analizar el formulario.")
    else:
        print("Ejecución cancelada.")