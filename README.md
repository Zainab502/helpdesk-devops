# IT Helpdesk (simple ticketing system)

Two containers (`web`: PHP/Apache, `db`: MySQL) run with Docker Compose and are built, tested and released by Jenkins.
Users can **submit a ticket** and **see its status**. `/health.php` reports whether the app can reach the database.
Out of scope on purpose: logins and changing a ticket's status. The focus is the DevOps pipeline.

## Run it
```bash
docker compose up -d --build
# open http://localhost:8081 

I hope you enjoy this project as much as I did when developing it !
