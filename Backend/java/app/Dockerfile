# -------- Build stage (compile jar inside container) --------
FROM maven:3.9.9-eclipse-temurin-17 AS build
WORKDIR /build

# Because docker-compose build context is project root, pom.xml and src are under /app
COPY app/pom.xml ./pom.xml
COPY app/src ./src

RUN mvn -q -DskipTests package

# -------- Run stage --------
FROM eclipse-temurin:17-jre
WORKDIR /app

# copy the built jar (single jar) into a stable name
COPY --from=build /build/target/*.jar /app/app.jar

ENTRYPOINT ["java","-jar","/app/app.jar"]