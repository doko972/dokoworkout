package com.doko972.dokoworkout.ui.nutrition

import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.setValue
import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import androidx.lifecycle.viewmodel.initializer
import androidx.lifecycle.viewmodel.viewModelFactory
import com.doko972.dokoworkout.data.Repository
import com.doko972.dokoworkout.data.api.toUserMessage
import com.doko972.dokoworkout.data.model.ShoppingItem
import com.doko972.dokoworkout.data.model.ShoppingList
import com.doko972.dokoworkout.ui.repository
import kotlinx.coroutines.CancellationException
import kotlinx.coroutines.Job
import kotlinx.coroutines.launch
import java.time.DayOfWeek
import java.time.LocalDate
import java.time.temporal.TemporalAdjusters

data class ShoppingUiState(
    val loading: Boolean = true,
    val error: String? = null,
    val list: ShoppingList? = null,
    val checked: Set<String> = emptySet(),   // articles dans le panier (voir checkKey)
)

// Un article dont la quantité a changé redevient à acheter : la quantité fait partie de la clé
fun checkKey(item: ShoppingItem): String = "${item.foodId}|${item.quantity}"

// Liste de courses : calculée par le serveur ; les cases cochées restent sur le téléphone, donc utilisables sans réseau
class ShoppingViewModel(private val repository: Repository) : ViewModel() {
    var state by mutableStateOf(ShoppingUiState())
        private set
    var nextWeek by mutableStateOf(false)
        private set
    private var loading: Job? = null

    private val monday: String
        get() = LocalDate.now().with(TemporalAdjusters.previousOrSame(DayOfWeek.MONDAY)).plusWeeks(if (nextWeek) 1 else 0).toString()

    init {
        load()
    }

    fun showWeek(next: Boolean) {
        nextWeek = next
        load()
    }

    fun load() {
        state = ShoppingUiState()
        loading?.cancel()   // l'autre semaine, si elle n'a pas fini d'arriver
        loading = viewModelScope.launch {
            state = try {
                val list = repository.shoppingList(monday)
                val valid = list.aisles.flatMap { it.items }.map(::checkKey)
                ShoppingUiState(loading = false, list = list, checked = repository.checkedItems(list.week).intersect(valid.toSet()))
            } catch (e: CancellationException) {
                throw e
            } catch (e: Exception) {
                ShoppingUiState(loading = false, error = e.toUserMessage())
            }
        }
    }

    fun toggle(item: ShoppingItem) {
        val key = checkKey(item)
        save(if (key in state.checked) state.checked - key else state.checked + key)
    }

    fun uncheckAll() = save(emptySet())

    private fun save(checked: Set<String>) {
        val week = state.list?.week ?: return
        state = state.copy(checked = checked)
        viewModelScope.launch { repository.saveCheckedItems(week, checked) }
    }

    companion object {
        val Factory = viewModelFactory { initializer { ShoppingViewModel(repository()) } }
    }
}
