# Same stack as on the laptop: MySQL 8.0 + PHP (mysqli), PHP's built-in server with router.php
FROM ubuntu:24.04
ENV DEBIAN_FRONTEND=noninteractive TZ=Asia/Ho_Chi_Minh
RUN apt-get update \
 && apt-get install -y --no-install-recommends mysql-server mysql-client php-cli php-mysql tzdata ca-certificates \
 && rm -rf /var/lib/apt/lists/*
COPY --chown=1000:1000 . /home/ubuntu/space
RUN chmod +x /home/ubuntu/space/start.sh
USER 1000
WORKDIR /home/ubuntu/space
EXPOSE 10000
CMD ["./start.sh"]
