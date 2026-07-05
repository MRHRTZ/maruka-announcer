import { deploy, excludeDefaults } from "@samkirkland/ftp-deploy";

async function deployToCPanel() {
    console.log("🚚 Deploy started");
    await deploy({
        server: process.env.FTP_SERVER,
        username: process.env.FTP_USERNAME,
        password: process.env.FTP_PASSWORD,
        port: parseInt(process.env.FTP_PORT || "21"),
        "server-dir": process.env.FTP_TARGET_DIR || "/",
        exclude: [
            "**/.git*",
            "**/.git*/**",
            "**/node_modules/**",
            "**/tests/**",
            "**/.env*",
            "**/phpunit.xml",
            "**/docker-compose.yml",
            "**/docker/**",
            "**/package-lock.json",
            "**/package.json",
            "**/vite.config.js",
            "**/README.md",
            "**/.editorconfig",
            "**/.dockerignore",
            "**/public/**",
            "**/.htaccess.cpanel"
        ],
    });
    console.log("🚀 Deploy done!");
}

deployToCPanel();