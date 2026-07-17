from locust import HttpUser, task, between
from bs4 import BeautifulSoup
import random


class SpoilyticsUser(HttpUser):

    wait_time = between(1, 3)

    def on_start(self):
        # Ambil halaman login
        response = self.client.get("/login")

        soup = BeautifulSoup(response.text, "html.parser")
        token = soup.find("input", {"name": "_token"})["value"]

        # Login
        self.client.post(
            "/login",
            data={
                "_token": token,
                "email": "admin@gmail.com",
                "password": "password"
            },
        )

    #################################################

    @task(5)
    def dashboard(self):
        self.client.get("/dashboard")

    #################################################

    @task(10)
    def latest_sensor(self):
        self.client.get("/sensor/latest")

    #################################################

    @task(10)
    def sensor_status(self):
        self.client.get("/sensor/status")

    #################################################

    @task(2)
    def toggle_sensor(self):

        status = random.choice(["active", "inactive"])

        self.client.post(
            "/sensor/toggle",
            data={
                "status": status
            }
        )

    #################################################

    @task(1)
    def landing(self):
        self.client.get("/")

    #################################################

    def on_stop(self):
        self.client.post("/logout")