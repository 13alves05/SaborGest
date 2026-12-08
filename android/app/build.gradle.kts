import java.net.URI

plugins {
    id("com.android.application")
    id("org.jetbrains.kotlin.android")
}

// Pode ser substituída nas propriedades Gradle sem alterar o código da aplicação.
val apiBaseUrl = providers.gradleProperty("SABORGEST_API_BASE_URL")
    .orElse("http://10.0.2.2/saborgest/api/v1/")
    .get()

// A variante release nunca deve compilar com a URL HTTP do emulador/XAMPP.
val validateReleaseApiUrl by tasks.registering {
    group = "verification"
    description = "Confirma que a variante release usa uma API HTTPS."

    doLast {
        val configuredUrl = apiBaseUrl.trim()
        val parsedUrl = runCatching { URI(configuredUrl) }.getOrNull()
        if (parsedUrl?.scheme != "https"
            || parsedUrl.host.isNullOrBlank()
            || !parsedUrl.path.orEmpty().endsWith("/api/v1/")) {
            throw GradleException(
                "A release exige SABORGEST_API_BASE_URL com HTTPS e caminho terminado em /api/v1/. " +
                    "Passa a URL confirmada da UA com -PSABORGEST_API_BASE_URL=https://.../api/v1/"
            )
        }
    }
}

tasks.matching { it.name == "assembleRelease" || it.name == "bundleRelease" }.configureEach {
    dependsOn(validateReleaseApiUrl)
}

android {
    namespace = "com.saborgest.app"
    compileSdk = 35

    defaultConfig {
        applicationId = "com.saborgest.app"
        minSdk = 27
        targetSdk = 35
        versionCode = 1
        versionName = "1.0.0"

        buildConfigField("String", "API_BASE_URL", "\"$apiBaseUrl\"")
    }

    buildTypes {
        debug {
            isMinifyEnabled = false
        }

        release {
            // Mantido desligado: sem Android SDK não foi possível compilar e testar a
            // release com R8. As regras já estão em proguard-rules.pro.
            isMinifyEnabled = false
            proguardFiles(
                getDefaultProguardFile("proguard-android-optimize.txt"),
                "proguard-rules.pro"
            )
        }
    }

    buildFeatures {
        buildConfig = true
        viewBinding = true
    }

    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_17
        targetCompatibility = JavaVersion.VERSION_17
    }

    kotlinOptions {
        jvmTarget = "17"
    }
}

dependencies {
    implementation("androidx.core:core-ktx:1.15.0")
    implementation("androidx.appcompat:appcompat:1.7.0")
    implementation("androidx.recyclerview:recyclerview:1.4.0")
    implementation("androidx.lifecycle:lifecycle-runtime-ktx:2.8.7")
    implementation("org.jetbrains.kotlinx:kotlinx-coroutines-android:1.9.0")

    implementation("com.squareup.retrofit2:retrofit:2.11.0")
    implementation("com.squareup.retrofit2:converter-gson:2.11.0")
    implementation("com.squareup.okhttp3:okhttp:4.12.0")
    implementation("com.journeyapps:zxing-android-embedded:4.3.0")
}
