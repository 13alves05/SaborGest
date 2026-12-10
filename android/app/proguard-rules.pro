# Regras para quando isMinifyEnabled for ativado na variante release.
# Ainda não foram validadas: sem Android SDK não foi possível compilar a release.
# Antes de ativar, compilar assembleRelease e testar o login, o quiosque e o stock.

# O Gson e o Retrofit precisam das assinaturas genéricas e das anotações.
-keepattributes Signature, InnerClasses, EnclosingMethod
-keepattributes RuntimeVisibleAnnotations, RuntimeVisibleParameterAnnotations, AnnotationDefault

# Os modelos de ApiModels.kt são lidos e escritos pelo Gson por reflexão.
# Vários campos não têm @SerializedName, por isso os nomes não podem ser alterados.
-keepclassmembers class com.saborgest.app.** {
    <init>(...);
    <fields>;
}
