<div align="center">

# 🚀 TO-B DataTransfer

### 📦 Secure, Instant, Anonymous Data Transfer Tool

[![PHP Version](https://img.shields.io/badge/PHP-8.0+-777BB4?style=flat-square&logo=php&logoColor=white)](https://php.net)
[![License](https://img.shields.io/badge/License-Proprietary-blue?style=flat-square)](LICENSE)
[![SQLite](https://img.shields.io/badge/Database-SQLite-003B57?style=flat-square&logo=sqlite&logoColor=white)](https://sqlite.org)

**English** | [中文](#-to-b-数据速递)

</div>

---

## ✨ Features

- 🔐 **Secure Transfer** - End-to-end encrypted file and text sharing
- ⚡ **Instant Delivery** - Generate pickup codes in seconds
- 👤 **Anonymous** - No registration required, privacy-first design
- 📱 **Responsive** - Works seamlessly on desktop and mobile
- 🌍 **Multi-language** - Supports English and Chinese
- ☁️ **Cloud Ready** - Optional Cloudflare R2 storage support

## 📋 Requirements

- PHP 8.0+
- SQLite3 extension
- cURL extension
- PDO extension

## 🛠️ Installation

### 1. Clone the repository

```bash
git clone https://github.com/moa2com/2b-datatransfer.git
cd 2b-datatransfer
```

### 2. Install dependencies

```bash
composer install
```

### 3. Configure permissions

```bash
chmod -R 755 storage/
chmod -R 755 public/
```

### 4. Configure web server

Point your web server document root to the `public/` directory.

**Nginx rewrite rules:**
```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
```

## 📖 Usage

### Upload Files

1. Click **"Send"** tab
2. Drag & drop files or click to select
3. Set expiration time and download limits
4. Click **"Generate Code"**
5. Share the 6-digit pickup code

### Share Text

1. Click **"Share Text"** tab
2. Paste or type your text content
3. Configure settings
4. Get your pickup code

### Retrieve Files

1. Enter the 6-digit pickup code
2. Click retrieve button
3. Download or view content

## 📁 Project Structure

```
├── config/           # Configuration files
├── public/           # Web root (entry point)
│   ├── assets/       # Static assets (CSS, JS)
│   └── index.php     # Application entry
├── src/              # Application source code
│   ├── Controllers/  # Request handlers
│   ├── Core/         # Framework core
│   ├── Models/       # Data models
│   ├── Services/     # Business logic
│   ├── Storage/      # Storage adapters
│   └── Utils/        # Utility classes
└── storage/          # File storage & logs
```

## ⚙️ Configuration

### Storage Options

Edit `config/storage.php` to switch between local and R2 storage:

```php
return [
    'default' => 'local', // or 'r2'
    'drivers' => [
        'local' => [...],
        'r2' => [...],
    ],
];
```

## 📄 License

This project is proprietary software. All rights reserved.

---

<div align="center">

# 🚀 TO-B 数据速递

### 📦 安全、即时、匿名的数据传输工具

[![PHP Version](https://img.shields.io/badge/PHP-8.0+-777BB4?style=flat-square&logo=php&logoColor=white)](https://php.net)
[![License](https://img.shields.io/badge/License-Proprietary-blue?style=flat-square)](LICENSE)
[![SQLite](https://img.shields.io/badge/Database-SQLite-003B57?style=flat-square&logo=sqlite&logoColor=white)](https://sqlite.org)

[English](#-to-b-datatransfer) | **中文**

</div>

---

## ✨ 功能特点

- 🔐 **安全传输** - 端到端加密的文件和文本分享
- ⚡ **即时送达** - 秒级生成取件码
- 👤 **匿名使用** - 无需注册，隐私优先
- 📱 **响应式设计** - 完美适配桌面和移动设备
- 🌍 **多语言支持** - 支持中文和英文
- ☁️ **云存储就绪** - 可选 Cloudflare R2 存储支持

## 📋 环境要求

- PHP 8.0+
- SQLite3 扩展
- cURL 扩展
- PDO 扩展

## 🛠️ 安装步骤

### 1. 克隆仓库

```bash
git clone https://github.com/moa2com/2b-datatransfer.git
cd 2b-datatransfer
```

### 2. 安装依赖

```bash
composer install
```

### 3. 配置权限

```bash
chmod -R 755 storage/
chmod -R 755 public/
```

### 4. 配置 Web 服务器

将 Web 服务器的文档根目录指向 `public/` 目录。

**Nginx 伪静态规则：**
```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
```

## 📖 使用说明

### 上传文件

1. 点击 **"发件"** 标签
2. 拖拽文件或点击选择文件
3. 设置有效期和下载限制
4. 点击 **"生成取件码"**
5. 分享 6 位取件码给接收者

### 分享文本

1. 点击 **"分享文本"** 标签
2. 粘贴或输入文本内容
3. 配置相关设置
4. 获取取件码

### 取件

1. 输入 6 位取件码
2. 点击取件按钮
3. 下载文件或查看内容

## 📁 项目结构

```
├── config/           # 配置文件
├── public/           # Web 根目录（入口）
│   ├── assets/       # 静态资源（CSS、JS）
│   └── index.php     # 应用入口
├── src/              # 应用源代码
│   ├── Controllers/  # 请求处理器
│   ├── Core/         # 框架核心
│   ├── Models/       # 数据模型
│   ├── Services/     # 业务逻辑
│   ├── Storage/      # 存储适配器
│   └── Utils/        # 工具类
└── storage/          # 文件存储和日志
```

## ⚙️ 配置说明

### 存储选项

编辑 `config/storage.php` 切换本地存储或 R2 云存储：

```php
return [
    'default' => 'local', // 或 'r2'
    'drivers' => [
        'local' => [...],
        'r2' => [...],
    ],
];
```

## 📄 许可证

本项目为专有软件，保留所有权利。

---

<div align="center">

**Made with ❤️ by TO-B Team**

</div>
