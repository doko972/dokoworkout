package com.doko972.dokoworkout.data

import android.content.Context
import androidx.work.BackoffPolicy
import androidx.work.Constraints
import androidx.work.CoroutineWorker
import androidx.work.ExistingWorkPolicy
import androidx.work.NetworkType
import androidx.work.OneTimeWorkRequestBuilder
import androidx.work.WorkManager
import androidx.work.WorkerParameters
import com.doko972.dokoworkout.DokoApp
import java.util.concurrent.TimeUnit

// Tâche de fond confiée à WorkManager : envoie les séances et le cardio en attente au back-office.
// Android la lance quand le téléphone a du réseau, même si l'app est fermée.
class SyncWorker(context: Context, params: WorkerParameters) : CoroutineWorker(context, params) {
    override suspend fun doWork(): Result {
        val repository = (applicationContext as DokoApp).container.repository
        val result = repository.syncPending()

        // Il reste des envois que le serveur n'a pas refusées : il était injoignable,
        // WorkManager réessaiera plus tard (30 s, 1 min, 2 min, 4 min... jusqu'à 5 h)
        val ids = repository.pendingLogs().map { it.clientId } + repository.pendingCardio().map { it.clientId }
        val waiting = ids.any { it !in result.errors }
        return if (waiting) Result.retry() else Result.success()
    }

    companion object {
        private const val NAME = "sync-pending-logs"

        // Programme un envoi dès que le réseau est là. REPLACE : relance tout de suite au lieu
        // d'attendre la fin d'un délai de réessai (sans risque de doublon grâce au client_id).
        fun enqueue(context: Context) {
            val request = OneTimeWorkRequestBuilder<SyncWorker>()
                .setConstraints(Constraints.Builder().setRequiredNetworkType(NetworkType.CONNECTED).build())
                .setBackoffCriteria(BackoffPolicy.EXPONENTIAL, 30, TimeUnit.SECONDS)
                .build()
            WorkManager.getInstance(context).enqueueUniqueWork(NAME, ExistingWorkPolicy.REPLACE, request)
        }
    }
}
