package com.nongsan.repository;

import com.nongsan.entity.ChiTietFlashSale;
import com.nongsan.entity.ChiTietFlashSaleId;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.data.jpa.repository.Query;
import org.springframework.data.repository.query.Param;
import org.springframework.stereotype.Repository;

import java.util.List;
import java.util.Optional;

@Repository
public interface ChiTietFlashSaleRepository extends JpaRepository<ChiTietFlashSale, ChiTietFlashSaleId> {
    List<ChiTietFlashSale> findByMaFS(Integer maFS);

    @Query("SELECT c FROM ChiTietFlashSale c JOIN FETCH c.nongSan WHERE c.maFS = :maFS")
    List<ChiTietFlashSale> findByMaFSWithNongSan(@Param("maFS") Integer maFS);

    Optional<ChiTietFlashSale> findByMaFSAndMaNS(Integer maFS, Integer maNS);
}
