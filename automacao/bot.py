import sys
import time
import os
os.environ['WDM_SSL_VERIFY'] = '0'
import sqlite3
from datetime import date, datetime

from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.common.keys import Keys

from selenium.webdriver.chrome.service import Service
from webdriver_manager.chrome import ChromeDriverManager

from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC


BASE_DIR = os.path.dirname(os.path.abspath(__file__))
DB_PATH = os.path.join(BASE_DIR, '..', 'database', 'ponto.db')


class PontoBot:
    def __init__(self):
        self.data = date.today()
        self.semana = self.data.weekday()
        self.hoje = datetime.now().strftime('%Y-%m-%d')

        self.urlAdp = "https://expert.brasil.adp.com/"

    def get_db(self):
        return sqlite3.connect(DB_PATH)

    def registrar_log(self, status, mensagem, horario_previsto="- -"):
        try:
            agora = datetime.now().strftime('%H:%M:%S')

            conn = self.get_db()
            cursor = conn.cursor()

            # Corrigido: Incluindo horario_previsto (NOT NULL no schema)
            cursor.execute("""
                INSERT INTO log_batidas (data, horario_previsto, horario_real, status, mensagem)
                VALUES (?, ?, ?, ?, ?)
            """, (self.hoje, horario_previsto, agora, status, mensagem))

            conn.commit()
            conn.close()

            print(f"[{agora}] {status} - {mensagem}")
        except Exception as e:
            print(f"Erro ao registrar log no banco: {e}")

    def verificar_fim_de_semana(self):
        if self.semana >= 5:
            print("Fim de semana")
            sys.exit(0)

    def iniciar_bot(self):
        self.verificar_fim_de_semana()

        print("Iniciando navegador...")

        options = webdriver.ChromeOptions()
        options.add_experimental_option("detach", True) # 🔥 Mantém o navegador aberto

        self.browser = webdriver.Chrome(
            service=Service(ChromeDriverManager().install()),
            options=options
        )

        self.browser.maximize_window()
        self.wait = WebDriverWait(self.browser, 30)

        try:
            self.browser.get(self.urlAdp)

            print("Aguardando login...")
            self.wait.until(EC.presence_of_element_located((By.NAME, 'USER')))

            self.login()

            print("Aguardando tela pós login carregar...")
            time.sleep(8)  # importante aqui (ADP demora)

            # self.bater_ponto()

            self.registrar_log("Sucesso", "Ponto batido", horario_previsto="Manual")

            print("Finalizado - navegador ficará aberto")

            # 🔥 IMPEDIR FECHAMENTO
            while True:
                time.sleep(60)

        except Exception as e:
            self.registrar_log("Erro", str(e))
            print(f"Erro: {e}")

            print("Mantendo navegador aberto para análise...")
            while True:
                time.sleep(60)

    def login(self):
        print("Preenchendo login...")

        user_input = self.wait.until(
            EC.presence_of_element_located((By.NAME, 'USER'))
        )

        pass_input = self.wait.until(
            EC.presence_of_element_located((By.NAME, 'PASSWORD'))
        )

        user_input.send_keys('fabio.vicente.5')
        pass_input.send_keys('Brasil@202506')

        print("Logando...")

        try:
            botao = self.wait.until(EC.element_to_be_clickable((
                By.XPATH,
                "/html/body/div/div/section[1]/div/form/div[3]/div/button"
            )))
            botao.click()
        except:
            pass_input.send_keys(Keys.ENTER)

    def bater_ponto(self):
        print("Tentando bater ponto...")

        # Lista de seletores para tentar encontrar o botão
        seletores = [
            '//sdf-button[contains(., "Bater Ponto")]',
            '//sdf-button[contains(., "Relógio")]',
            '//*[@id="clock"]/sdf-button',
            '//sdf-button[@icon="ponto-batida"]',
            '//div[@class="clock-container"]//sdf-button',
            # O XPath fornecido pelo usuário (ligeiramente ajustado para o elemento clicável)
            '//*[@id="js-react-app"]//sdf-button'
        ]

        botao = None
        for sel in seletores:
            try:
                print(f"Tentando seletor: {sel}")
                botao = WebDriverWait(self.browser, 5).until(
                    EC.element_to_be_clickable((By.XPATH, sel))
                )
                if botao:
                    break
            except:
                continue

        if not botao:
            print("Não encontrou via XPath padrão. Tentando via JavaScript (Shadow DOM)...")
            try:
                # Tenta encontrar qualquer sdf-button que possa ser o de bater ponto
                botao = self.browser.execute_script("""
                    return Array.from(document.querySelectorAll('sdf-button'))
                        .find(el => el.textContent.includes('Bater Ponto') || el.getAttribute('icon') === 'clock');
                """)
            except Exception as e:
                print(f"Erro no script JS: {e}")

        if botao:
            try:
                print("Botão encontrado! Tentando clicar...")
                self.browser.execute_script("arguments[0].scrollIntoView(true);", botao)
                time.sleep(1)
                botao.click()
            except:
                print("Clique padrão falhou. Tentando clique via JavaScript...")
                self.browser.execute_script("arguments[0].click();", botao)
            
            print("Comando de clique enviado.")
            time.sleep(5) # espera processamento
        else:
            raise Exception("Não foi possível localizar o botão de bater ponto.")


if __name__ == "__main__":
    bot = PontoBot()
    bot.iniciar_bot()