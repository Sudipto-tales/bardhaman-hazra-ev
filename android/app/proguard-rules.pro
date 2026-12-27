# kotlinx.serialization + Retrofit ship their own consumer rules.

# R8 full mode strips the generic signatures of suspend Retrofit methods (Continuation<Response<T>>):
# Retrofit then sees Object → "Unable to create converter for class java.lang.Object", the UploadWorker
# crashed on attendance/visits (staging 2026-12-27). Keep the API interface + its DTOs whole.
-keepattributes Signature, InnerClasses, EnclosingMethod, RuntimeVisibleAnnotations, RuntimeVisibleParameterAnnotations, AnnotationDefault
-keep,allowobfuscation interface com.tracker.field.data.Api { *; }
-keep,allowobfuscation,allowshrinking class kotlin.coroutines.Continuation
-keep,allowobfuscation,allowshrinking class retrofit2.Response
-keep @kotlinx.serialization.Serializable class com.tracker.field.** { *; }
