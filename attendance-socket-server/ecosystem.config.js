module.exports = {
  apps: [
    {
      name: "attendance-server-socket",
      script: "socket-server.js",
      watch: false,
      env: {
        NODE_ENV: "development"
      }
    }
  ]
};
