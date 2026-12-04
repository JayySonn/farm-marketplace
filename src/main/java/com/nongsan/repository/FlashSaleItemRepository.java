package com.nongsan.repository;

import com.nongsan.entity.FlashSaleItem;
import com.nongsan.entity.FlashSaleItemId;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.data.jpa.repository.Query;
import org.springframework.data.repository.query.Param;
import org.springframework.stereotype.Repository;

import java.util.List;
import java.util.Optional;

@Repository
public interface FlashSaleItemRepository extends JpaRepository<FlashSaleItem, FlashSaleItemId> {
    List<FlashSaleItem> findByMaFS(Integer maFS);

    @Query("SELECT c FROM FlashSaleItem c JOIN FETCH c.nongSan WHERE c.maFS = :maFS")
    List<FlashSaleItem> findByMaFSWithNongSan(@Param("maFS") Integer maFS);

    Optional<FlashSaleItem> findByMaFSAndMaNS(Integer maFS, Integer maNS);
}
