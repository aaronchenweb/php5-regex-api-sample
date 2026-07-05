php -S localhost:8000

Curl tests:

  curl -X GET http://localhost:8000/api/users

  curl -X POST http://localhost:8000/api/users \
    -H 'Content-Type: application/json' \
    -d '{"name":"Alice Brown","email":"alice@example.com","job":"Designer"}'

  curl -X GET http://localhost:8000/api/users/1

  curl -X PUT http://localhost:8000/api/users/1 \
    -H 'Content-Type: application/json' \
    -d '{"name":"John Updated","email":"john.updated@example.com","job":"Senior Engineer"}'

  curl -X PATCH http://localhost:8000/api/users/1 \
    -H 'Content-Type: application/json' \
    -d '{"job":"Engineering Manager"}'

  curl -X DELETE http://localhost:8000/api/users/1
